<?php

namespace App\Controller;

use App\Entity\Offer;
use App\Form\OfferType;
use App\Repository\CandidatureRepository;
use App\Services\UpdateOffers;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Workflow\WorkflowInterface;
use OpenApi\Attributes as OA;

final class OfferController extends AbstractController
{
    #[Route('/add_offer', name: 'add_offer')]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $offer = new Offer();
        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();
            $offer->setUser($user);
            $offer->setStatus('draft');
            $entityManager->persist($offer);
            $entityManager->flush();
            return $this->redirectToRoute('offers');
        }

        return $this->render('offer/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/offers', name: 'offers')]
    public function offers(Request $request, EntityManagerInterface $entityManager, CandidatureRepository $candidatureRepository, UpdateOffers $updateOffers): Response
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        $updateOffers->updateOffers($entityManager->getRepository(Offer::class)->findAll());

        if ($isAdmin) {
            $offers = $entityManager->getRepository(Offer::class)->findAll();
        } else {
            $offers = $entityManager->getRepository(Offer::class)->findBy(['status' => 'published']);
        }

        $appliedOfferIds = [];
        if ($this->getUser()) {
            $appliedOfferIds = $candidatureRepository->findAppliedOfferIdsByUser($this->getUser());
        }

        return $this->render('offer/list.html.twig', [
            'offers'          => $offers,
            'appliedOfferIds' => $appliedOfferIds,
            'isAdmin'         => $isAdmin,
        ]);
    }

    #[Route('/edit-offer/{id}', name: 'edit_offer')]
    #[IsGranted("ROLE_ADMIN")]
    public function editOffer(Request $request, EntityManagerInterface $entityManager, Offer $offer): Response
    {
        if (!$offer) {
            throw $this->createNotFoundException('Offer not found');
        }

        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offer->setUser($this->getUser());
            $entityManager->persist($offer);
            $entityManager->flush();
            return $this->redirectToRoute('offers');
        }

        return $this->render('offer/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/offer/{id}', name: 'show_offer')]
    public function showOffer(Offer $offer): Response
    {
        if (!$offer) {
            throw $this->createNotFoundException('Offre introuvable');
        }

        return $this->render('offer/show.html.twig', [
            'offer' => $offer,
        ]);
    }

    #[Route('/offer/{id}/transition/{transition}', name: 'offer_transition')]
    #[IsGranted('ROLE_ADMIN')]
    public function offerTransition(
        EntityManagerInterface $entityManager,
        #[Target('offer_review')] WorkflowInterface $offerReview,
        int $id,
        string $transition
    ): Response {
        $offer = $entityManager->getRepository(Offer::class)->find($id);
        if (!$offer) {
            $this->addFlash('error', 'Offre introuvable.');
            return $this->redirectToRoute('offers');
        }
        if ($offerReview->can($offer, $transition)) {
            $offerReview->apply($offer, $transition);
            $entityManager->flush();
            $this->addFlash('success', 'Statut mis à jour : ' . $offer->getStatus());
        } else {
            $this->addFlash('warning', 'Transition « ' . $transition . ' » impossible depuis le statut « ' . $offer->getStatus() . ' ».');
        }
        return $this->redirectToRoute('offers');
    }

    #[Route('/delete_offer/{id}', name: 'delete_offer')]
    #[IsGranted("ROLE_ADMIN")]
    public function deleteOffer(Request $request, EntityManagerInterface $entityManager, Offer $offer): Response
    {
        if (!$offer) {
            throw $this->createNotFoundException('Offer not found');
        }

        $entityManager->remove($offer);
        $entityManager->flush();

        return $this->redirectToRoute('offers');
    }
}