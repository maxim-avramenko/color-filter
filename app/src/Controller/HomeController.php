<?php

namespace App\Controller;

use App\Entity\Product;
use App\Service\ColorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route(
        '/{hex}/{delta}',
        name: 'app_home',
        requirements: [
            'hex' => '[0-9a-fA-F]{3,6}',
            'delta' => '\d+(\.\d+)?'
    ])]
    public function index(EntityManagerInterface $em, ColorService $colorService, string $hex, float $delta): Response
    {
        if (!$hex) {
            throw $this->createNotFoundException();
        }

        if (!$delta) {
            $delta = 20;
        }
        $lab = $colorService->hexToLab($hex);

        $products = $em->getRepository(Product::class)->findBySimilarColor(
            $lab['l'],
            $lab['a'],
            $lab['b'],
            $delta
        );
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
            'products' => $products,
            'requestHex' => $hex,
        ]);
    }
}
