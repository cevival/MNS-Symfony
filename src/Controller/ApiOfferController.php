<?php

namespace App\Controller;

use App\Entity\Offer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA;
use Nelmio\ApiDocBundle\Attribute\Model;

#[OA\Tag(name: 'Offers')]
#[Route('/api/offers', name: 'api_offers_')]
final class ApiOfferController extends AbstractController
{
    #[Route('/', name: 'list', methods: ['GET'])]
    #[OA\Get(summary: 'Lister toutes les offres', description: 'Retourne la liste complète des offres disponibles.')]
    #[OA\Response(
        response: 200,
        description: 'Liste des offres',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Offer::class, groups: ['offer:read']))
        )
    )]
    #[OA\Response(response: 401, description: 'Non autorisé – token JWT requis')]
    public function index(EntityManagerInterface $entityManager, SerializerInterface $serializer): JsonResponse
    {
        $offers = $entityManager->getRepository(Offer::class)->findAll();
        $data = $serializer->serialize($offers, 'json', ['groups' => 'offer:read']);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('/add-offer', name: 'add_offer', methods: ['POST'])]
    #[IsGranted("ROLE_ADMIN")]
    #[OA\Post(summary: 'Créer une offre', description: "Crée une nouvelle offre d'emploi. Nécessite ROLE_ADMIN.")]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            type: 'object',
            required: ['title', 'description', 'tags'],
            properties: [
                new OA\Property(property: 'title', type: 'string', example: 'Développeur Symfony'),
                new OA\Property(property: 'description', type: 'string', example: 'Description du poste...'),
                new OA\Property(property: 'tags', type: 'string', example: 'PHP, Symfony, Docker'),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'Offre créée avec succès',
        content: new OA\JsonContent(ref: new Model(type: Offer::class, groups: ['offer:read']))
    )]
    #[OA\Response(response: 403, description: 'Accès refusé – ROLE_ADMIN requis')]
    public function addOffer(Request $request, EntityManagerInterface $entityManager, SerializerInterface $serializer): JsonResponse
    {
        $offer = $serializer->deserialize($request->getContent(), Offer::class, 'json');

        $user = $this->getUser();
        $offer->setUser($user);

        $entityManager->persist($offer);
        $entityManager->flush();

        $data = $serializer->serialize($offer, 'json', ['groups' => 'offer:read']);

        return new JsonResponse($data, Response::HTTP_CREATED, [], true);
    }

    #[Route('/edit-offer/{id}', name: 'edit_offer', methods: ['PUT'])]
    #[IsGranted("ROLE_ADMIN")]
    #[OA\Put(summary: 'Modifier une offre', description: "Met à jour une offre existante par son ID. Nécessite ROLE_ADMIN.")]
    #[OA\Parameter(name: 'id', in: 'path', required: true, description: "ID de l'offre", schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'title', type: 'string', example: 'Développeur Symfony'),
                new OA\Property(property: 'description', type: 'string', example: 'Description mise à jour...'),
                new OA\Property(property: 'tags', type: 'string', example: 'PHP, Symfony, Docker'),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Offre mise à jour avec succès',
        content: new OA\JsonContent(ref: new Model(type: Offer::class, groups: ['offer:read']))
    )]
    #[OA\Response(response: 404, description: 'Offre introuvable')]
    #[OA\Response(response: 403, description: 'Accès refusé – ROLE_ADMIN requis')]
    public function editOffer(Request $request, EntityManagerInterface $entityManager, SerializerInterface $serializer, int $id): JsonResponse
    {
        $offer = $entityManager->getRepository(Offer::class)->find($id);

        if (!$offer) {
            return new JsonResponse(['message' => 'Offer not found'], Response::HTTP_NOT_FOUND);
        }

        $serializer->deserialize($request->getContent(), Offer::class, 'json', [
            AbstractNormalizer::OBJECT_TO_POPULATE => $offer,
        ]);

        $entityManager->flush();

        $data = $serializer->serialize($offer, 'json', ['groups' => 'offer:read']);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('/offer/{id}', name: 'show_offer', methods: ['GET'])]
    #[OA\Get(summary: 'Détail d\'une offre', description: "Retourne le détail d'une offre par son ID.")]
    #[OA\Parameter(name: 'id', in: 'path', required: true, description: "ID de l'offre", schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(
        response: 200,
        description: 'Détail de l\'offre',
        content: new OA\JsonContent(ref: new Model(type: Offer::class, groups: ['offer:read']))
    )]
    #[OA\Response(response: 404, description: 'Offre introuvable')]
    public function showOffer(Offer $offer, SerializerInterface $serializer): JsonResponse
    {
        $data = $serializer->serialize($offer, 'json', ['groups' => 'offer:read']);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('/delete_offer/{id}', name: 'delete_offer', methods: ['DELETE'])]
    #[IsGranted("ROLE_ADMIN")]
    #[OA\Delete(summary: 'Supprimer une offre', description: "Supprime une offre par son ID. Nécessite ROLE_ADMIN.")]
    #[OA\Parameter(name: 'id', in: 'path', required: true, description: "ID de l'offre", schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Offre supprimée avec succès')]
    #[OA\Response(response: 404, description: 'Offre introuvable')]
    #[OA\Response(response: 403, description: 'Accès refusé – ROLE_ADMIN requis')]
    public function deleteOffer(EntityManagerInterface $entityManager, int $id): JsonResponse
    {
        $offer = $entityManager->getRepository(Offer::class)->find($id);

        if (!$offer) {
            return new JsonResponse(['message' => 'Offer not found'], Response::HTTP_NOT_FOUND);
        }

        $entityManager->remove($offer);
        $entityManager->flush();

        return new JsonResponse(['message' => 'Offer deleted successfully'], Response::HTTP_NO_CONTENT);
    }
}