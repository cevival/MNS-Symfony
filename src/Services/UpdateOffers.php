<?php

namespace App\Services;

use App\Entity\Offer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Workflow\WorkflowInterface;

class UpdateOffers
{
    public function __construct(
        #[Target('offer_review')] private WorkflowInterface $offerReview,
        private EntityManagerInterface $entityManager
    ) {}

    public function updateOffers(array $offers): void
    {
        foreach ($offers as $offer) {
            if ($this->offerReview->can($offer, 'submit_for_review')) {
                $this->offerReview->apply($offer, 'submit_for_review');
            } elseif ($this->offerReview->can($offer, 'publish')) {
                $this->offerReview->apply($offer, 'publish');
            }
        }

        $this->entityManager->flush();
    }
}
