<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use Carbon\Carbon;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Ramsey\Uuid\Uuid;


#[AsCommand(
    name: 'app:parser',
    description: 'Add a short description for your command',
)]
class ParserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $imagesDir
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('arg1', InputArgument::OPTIONAL, 'Argument description')
            ->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $baseUrl = 'https://maxkon.ru';
        $catalogUrl = $baseUrl . '/catalog/vinyl-films/';
        $slugger = new AsciiSlugger();
        $page = 1;
        $category = $this->em->getRepository(Category::class)->findOneBy([
            'slug' => 'vinyl'
        ]);

        for ($page = 1; $page <= 8; $page++) {
            $url = $catalogUrl.'page/'.$page.'/';
            $output->writeln("Запрос каталога: $url");
            $response = $this->httpClient->request('GET', $url);
            $html = $response->getContent();

            $crawler = new Crawler($html);

    // Пример: товары на странице каталога — возможно, нужно скорректировать селекторы
            $crawler->filter('.product.product_cat-vinyl-films')->each(function (Crawler $node) use ($output, $baseUrl, $slugger, $category) {
                try {
                    // Пример (корректируй под реальную разметку):
                    $link = $node->filter('a.woocommerce-LoopProduct-link.woocommerce-loop-product__link')->attr('href');
                    $title = $node->filter('a > h2')->text('');
                    $price = $node->filter('span.mx-variant-price.mx-variant-price--otrez > span.amount > span > bdi')->text('');
                    if ($price) {
                        $imageUrl = $node->filter('a > img')->attr('src');

                        $output->writeln("Парсим товар: $title — цена: $price — ссылка: $link");

                        // Получаем страницу товара, чтобы взять описание и, возможно, более точную картинку
                        $itemResponse = $this->httpClient->request('GET', $link);
                        $itemHtml = $itemResponse->getContent();

                        $itemCrawler = new Crawler($itemHtml);
                        // Пример селектора описания — скорректировать под сайт
                        $description = '';
                        try {
                            $description = $itemCrawler->filter('.elementor-widget-woocommerce-product-content')->outerHtml();
                        } catch (\Exception $e) {
                            $output->writeln("Не удалось получить описание для $title");
                        }

                        // Крч, изображение (возможно, крупное) в странице товара
                        $imageSrc = $imageUrl;
                        try {
                            $imageSrc = $itemCrawler->filter('img.zoomImg')->attr('src');
                        } catch (\Exception $e) {
                            // fallback — оставляем то, что было
                        }
                        $imageUrlFull = $imageSrc;
                        if (!str_starts_with($imageSrc, 'http')) {
                            $imageUrlFull = $baseUrl . $imageSrc;
                        }

                        $output->writeln("Изображение: $imageUrlFull");

                        // Скачиваем изображение
                        $imageResponse = $this->httpClient->request('GET', $imageUrlFull);
                        $imageContent = $imageResponse->getContent();

                        // Генерируем имя файла
                        $imageName = Uuid::uuid4()->toString();
                        $imagePath = $this->imagesDir . '/' . $imageName . '.jpg';
                        file_put_contents($imagePath, $imageContent);
                        $output->writeln("Сохранили изображение: $imagePath");
                        $l = null;
                        $a = null;
                        $b = null;
                        $labString = exec('magick ' . $imagePath . ' -fuzz 15% -transparent white -alpha remove -scale 1x1\! -colorspace Lab -format "%[pixel:p{0,0}]" info:');
                        if (preg_match('/cielab\(\s*([-\d.]+)\s*,\s*([-\d.]+)\s*,\s*([-\d.]+)\s*\)/', $labString, $matches)) {
                            $l = floatval($matches[1]);
                            $a = floatval($matches[2]);
                            $b = floatval($matches[3]);
                        }
                        $output->writeln("L = $l, A = $a, B = $b");

                        $hexString = exec('magick ' . $imagePath . ' -fuzz 15% -transparent white -alpha remove -scale 1x1\! -format "%[hex:p{0,0}]" info:');
                        $hexColor = '#' . $hexString;
                        $cleanPrice = preg_replace('/[^\d,]/', '', $price);

                        // Берём целую часть до запятой
                        $parts = explode(',', $cleanPrice);
                        $price = $parts[0];

                        $slug = strtolower($slugger->slug($title)) . '--' . rand(1000, 9999);
                        // Создаем / обновляем сущность Product
                        $product = new Product();
                        $product->setName($title);
                        $product->setSlug($slug);
                        $product->setDescription($description);
                        //            // Убрать возможные символы валюты, пробелы и привести цену к числу
                        //            $priceNumber = preg_replace('/[^\d,\.]/u', '', $price);
                        //            // Заменим запятую на точку, если нужно
                        //            $priceNumber = str_replace(',', '.', $priceNumber);
                        $product->setPrice($price);
                        //
                        $product->setImage(basename($imagePath));
                        //
                        //            // HEX / LAB — пока пустые, ты можешь потом заполнять
                        $product->setColorHex($hexColor);
                        $product->setColorL($l);
                        $product->setColorA($a);
                        $product->setColorB($b);
                        $product->setSku($slug);
                        $product->setCategory($category);
                        $product->setStatus('active');
                        $product->setCreatedAt(Carbon::now());
                        $product->setUpdatedAt(Carbon::now());
                        $this->em->persist($product);
//                        $this->em->flush();

                        $output->writeln("Продукт добавлен: $title");
                    }
                } catch (\Exception $e) {
                    $output->writeln($e->getMessage());
                }
            });
        }
        $this->em->flush();
//        $this->em->clear();
//        $this->em->close();
        $output->writeln("Импорт завершен.");

        return Command::SUCCESS;
    }
}
