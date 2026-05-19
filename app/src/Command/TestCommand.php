<?php

namespace App\Command;

use App\Entity\Product;
use App\Service\ColorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:test',
    description: 'Add a short description for your command',
)]
class TestCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ColorService $colorService,
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
//            ->addArgument('color', InputArgument::OPTIONAL, 'Color in HEX')
            ->addOption('color', null, InputOption::VALUE_REQUIRED, 'Color in HEX1')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $hexColor = $input->getOption('color');


        if ($hexColor) {
            $io->note(sprintf('You passed an option: %s', $hexColor));
        }

//        list($r,$g,$b) = $this->colorService->hexToRgb($hexColor);

        $lab = $this->colorService->hexToLab($hexColor);

        $deltaE = 20;

        $products = $this->em->getRepository(Product::class)->findBySimilarColor(
            $lab['l'],
            $lab['a'],
            $lab['b'],
            $deltaE
        );
        /** @var Product $product */
        foreach ($products as $product) {
            $io->note(sprintf('Product [%s] %s: %s', $product->getId(), $product->getName(), $product->getColorHex()));
        }
        $io->success('Total products : ' . count($products));
//        $io->success('You have a new command! Now make it your own! Pass --help to see your options.');

        return Command::SUCCESS;
    }
}
