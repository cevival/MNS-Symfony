<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Entity\Offer;
use App\Form\CandidatureType;
use App\Services\FileUpload;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Workflow\WorkflowInterface;

final class CandidatureController extends AbstractController
{
    #[Route('/add-candidature/{id}', name: 'add_candidature')]
    #[IsGranted('ROLE_USER')]
    public function addCandidature(
        Request $request,
        EntityManagerInterface $entityManager,
        FileUpload $fileUpload,
        Offer $offer
    ): Response {
        $candidature = new Candidature();
        $form = $this->createForm(CandidatureType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $uploadedFile = $form->get('fichierJoint')->getData();

            if ($uploadedFile) {
                $newFilename = $fileUpload->upload($uploadedFile);
                $candidature->setFichierJoint($newFilename);
            }

            $candidature->setUser($this->getUser());
            $candidature->setStatus('pending');
            $candidature->setOffer($offer);
            $entityManager->persist($candidature);
            $entityManager->flush();

            return $this->redirectToRoute('candidatures');
        }

        return $this->render('candidature/add.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/candidatures', name: 'candidatures')]
    public function candidatures(EntityManagerInterface $entityManager): Response
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        if ($isAdmin) {
            $candidatures = $entityManager->getRepository(Candidature::class)->findAll();
        } else {
            $candidatures = $entityManager->getRepository(Candidature::class)->findBy([
                'user' => $this->getUser(),
            ]);
        }

        return $this->render('candidature/list.html.twig', [
            'candidatures' => $candidatures,
            'isAdmin'      => $isAdmin,
        ]);
    }

    #[Route('/candidature/{id}/transition/{transition}', name: 'candidature_transition')]
    #[IsGranted('ROLE_ADMIN')]
    public function applyTransition(
        EntityManagerInterface $entityManager,
        #[Target('candidacy_review')] WorkflowInterface $candidatureReview,
        int $id,
        string $transition
    ): Response {
        $candidature = $entityManager->getRepository(Candidature::class)->find($id);

        if (!$candidature) {
            return $this->redirectToRoute('candidatures');
        }

        if ($candidatureReview->can($candidature, $transition)) {
            $candidatureReview->apply($candidature, $transition);
            $entityManager->flush();
        }

        return $this->redirectToRoute('candidatures');
    }

    #[Route('/edit-candidature/{id}', name: 'edit_candidature')]
    #[IsGranted('ROLE_USER')]
    public function editCandidature(Request $request, EntityManagerInterface $entityManager, int $id): Response
    {
        $candidature = $entityManager->getRepository(Candidature::class)->find($id);

        if (!$candidature) {
            return $this->redirectToRoute('candidatures');
        }

        $form = $this->createForm(CandidatureType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($candidature);
            $entityManager->flush();

            return $this->redirectToRoute('candidatures');
        }

        return $this->render('candidature/add.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/delete-candidature/{id}', name: 'delete_candidature')]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteCandidature(EntityManagerInterface $entityManager, int $id): Response
    {
        $candidature = $entityManager->getRepository(Candidature::class)->find($id);

        if (!$candidature) {
            return $this->redirectToRoute('candidatures');
        }

        $entityManager->remove($candidature);
        $entityManager->flush();

        return $this->redirectToRoute('candidatures');
    }
}
