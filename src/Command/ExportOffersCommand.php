<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use App\Entity\Offer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Serializer\SerializerInterface;

#[AsCommand(
    name: 'app:export-data',
    description: 'Add a short description for your command',
)]
class ExportOffersCommand extends Command

{

    private EntityManagerInterface $entityManager;

    private SerializerInterface $serializer;

    public function __construct(
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        #[Autowire('%kernel.project_dir%/public/exports')] private string $exportsDirectory
    ) {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->serializer = $serializer;
    }

    protected function configure(): void
    {
        // $this
        //     ->addArgument('arg1', InputArgument::OPTIONAL, 'Argument description')
        //     ->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        // ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $offers = $this->entityManager->getRepository(Offer::class)->findAll();

        $data = $this->serializer->serialize($offers, 'json', ['groups' => 'offer:read']);

        if (!is_dir($this->exportsDirectory)) {
            mkdir($this->exportsDirectory, 0775, true);
        }

        file_put_contents($this->exportsDirectory . '/offers.json', $data);

        $io->success('Offres exportées dans ' . $this->exportsDirectory . '/offers.json');

        return Command::SUCCESS;
    }
}
