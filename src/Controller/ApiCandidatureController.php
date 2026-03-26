<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Entity\Offer;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use OpenApi\Attributes as OA;

#[Route(path: '/api/candidatures', name: 'api_candidatures_')]
final class ApiCandidatureController extends AbstractController
{
    #[Route(path: '/', name: 'list', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Retourne la liste des candidatures',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Candidature::class, groups: ['candidature:read']))
        )
    )]
    public function index(EntityManagerInterface $entityManager, SerializerInterface $serializer): JsonResponse
    {
        $candidatures = $entityManager->getRepository(Candidature::class)->findAll();
        $data = $serializer->serialize($candidatures, 'json', ['groups' => 'candidature:read']);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route(path: '/add-candidature/{id}', name: 'add', methods: ['POST'])]
    #[OA\Response(
        response: 201,
        description: 'Retourne la candidature créée',
        content: new OA\JsonContent(
            ref: new Model(type: Candidature::class, groups: ['candidature:read'])
        )
    )]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'fichierJoint', type: 'string', format: 'binary'),
                ]
            )
        )
    )]
    public function addCandidature(
        Request $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        SluggerInterface $slugger,
        #[Autowire('%kernel.project_dir%/public/uploads')] string $uploadsDirectory,
        int $id
    ): JsonResponse {
        $candidature = new Candidature();

        $message = $request->request->get('message');
        $candidature->setMessage($message ?? '');

        $uploadedFile = $request->files->get('fichierJoint');
        if ($uploadedFile) {
            $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '_' . uniqid() . '.' . $uploadedFile->guessExtension();

            $uploadedFile->move($uploadsDirectory, $newFilename);
            $candidature->setFichierJoint($newFilename);
        }

        $candidature->setUser($this->getUser());

        $offer = $entityManager->getRepository(Offer::class)->find($id);
        $candidature->setOffer($offer);

        $entityManager->persist($candidature);
        $entityManager->flush();

        $data = $serializer->serialize($candidature, 'json', ['groups' => 'candidature:read']);

        return new JsonResponse($data, Response::HTTP_CREATED, [], true);
    }

    #[Route(path: '/edit-candidature/{id}', name: 'edit', methods: ['PUT'])]
    #[OA\Response(
        response: 200,
        description: 'Retourne la candidature mise à jour',
        content: new OA\JsonContent(
            ref: new Model(type: Candidature::class, groups: ['candidature:read'])
        )
    )]
    #[OA\RequestBody(
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'fichierJoint', type: 'string'),
            ]
        )
    )]
    public function editCandidature(Request $request, EntityManagerInterface $entityManager, SerializerInterface $serializer, int $id): JsonResponse
    {
        $candidature = $entityManager->getRepository(Candidature::class)->find($id);

        if (!$candidature) {
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        }

        $serializer->deserialize($request->getContent(), Candidature::class, 'json', ['object_to_populate' => $candidature]);

        $entityManager->persist($candidature);
        $entityManager->flush();

        $data = $serializer->serialize($candidature, 'json', ['groups' => 'candidature:read']);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route(path: '/delete-candidature/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Response(
        response: 204,
        description: 'Candidature supprimée avec succès',
    )]
    public function deleteCandidature(EntityManagerInterface $entityManager, int $id): JsonResponse
    {
        $candidature = $entityManager->getRepository(Candidature::class)->find($id);

        if (!$candidature) {
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        }

        $entityManager->remove($candidature);
        $entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
