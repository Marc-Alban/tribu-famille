<?php

namespace App\Controller;

use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{
    /**
     * @Route("/products", name="product_index")
     * @Template("product/index.html.twig")
     */
    public function index()
    {
        $repo = $this->get('doctrine')->getRepository(\App\Entity\Product::class);
        $mailer = $this->get('mailer');

        return ['products' => $repo->findAll()];
    }
}
