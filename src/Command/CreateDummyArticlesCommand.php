<?php

namespace App\Command;

use App\Entity\Blog\Article\Article;
use App\Entity\Blog\Article\Category;
use App\Entity\User;
use App\Repository\Blog\Article\ArticleRepository;
use App\Repository\Blog\Article\CategoryRepository;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-dummy-articles',
    description: 'Creates dummy articles for Admin and NGO users.',
)]
class CreateDummyArticlesCommand extends Command
{
    public function __construct(
        private ArticleRepository $articleRepository,
        private CategoryRepository $categoryRepository,
        private UserRepository $userRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $admin = $this->userRepository->createQueryBuilder('u')
            ->where('u.emailAddress.email = :email')
            ->setParameter('email', 'admin@ecospot.local')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$admin) {
            $admin = $this->userRepository->findOneBy([]); // Get any user if not found
        }

        $ngo = $this->userRepository->createQueryBuilder('u')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%"ROLE_NGO"%')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$ngo) {
            $io->warning('No NGO user found. Using admin for all articles.');
            $ngo = $admin;
        }

        $categories = $this->categoryRepository->findAll();
        if (empty($categories)) {
            $cat = new Category();
            $cat->setName('Environment');
            $this->categoryRepository->save($cat, true);
            $categories = [$cat];
        }

        $stories = [
            'How to Reduce Your Carbon Footprint' => 'Start with the trips you already take. One day a week without the car, in Tunis or any dense city, cuts more than swapping a bulb. Pair that with a shorter shower and a fan instead of a cold room. EcoSpot tickets are for what you cannot fix alone: a bus line that never comes, a street with no shade, a pile that the municipality skips.',
            'The Importance of Local Waste Management' => 'A neighbourhood dump is not a moral failure of the people who live next to it. It is a missed collection, a missing bin, or a contractor who stopped. Report the place, the day, and a photo. That is enough for an NGO to assign a crew. Sorting at home only works after the truck actually arrives.',
            'Saving Water: 10 Tips for Your Home' => 'Fix the leak before you buy a gadget. A toilet that runs all night wastes more than a week of shorter showers. Water the plants at dusk. Keep a bottle in the fridge so the tap is not running while you wait for cold water. If the street pipe is broken, file a ticket with the cross-street, not a lecture.',
            'Protecting Urban Wildlife' => 'Swifts, hedgehogs, and stray cats share the same walls we do. Leaving a gap under a fence and skipping poison on the pavement is the whole policy. If a tree that hosts nests is about to be cut, the ticket needs the address and the date on the notice. Outrage without a place cannot be routed.',
            'Sustainable Gardening for Beginners' => 'A balcony tomato and a pot of mint will not save a watershed, and they do not have to. They teach you when the soil is dead and when the tap is the only rain. Use compost from the kitchen, not a bag of peat. If the shared courtyard is bare, an event on EcoSpot is a better tool than a post that shames the neighbours.',
            'The Impact of Plastic on Our Oceans' => 'Most of the plastic on a Mediterranean beach walked there from a wadi or a storm drain. The useful report is the drain, the market that hands out bags, the truck that loses its load. A photo of the outlet at low tide is worth more than a slogan. Bring a bag to a cleanup, then file what is still there the next morning.',
            'Renewable Energy: The Future of Our City' => 'A city does not get a solar roof because a homepage said so. It gets one when a school, a mosque, or a clinic has a roof that can take the weight and a bill that hurts. Write the building, the monthly cost if you know it, and who pays. NGOs can take that to a funder. A generic wish cannot.',
            'Community Clean-up Success Stories' => 'The cleanup that sticks is the one with a meeting point, water, gloves, and a truck at the end. Publish the event with a real hour. Afterwards, post what was collected and what was left, so the next crew does not guess. EcoSpot achievements exist for that after-picture, not for a trophy.',
        ];

        $article = null;
        foreach (array_values($stories) as $index => $title) {
            $title = array_keys($stories)[$index];
            $body = $stories[$title];
            $existing = $this->articleRepository->findOneBy(['title' => $title]);
            if ($existing instanceof Article) {
                if (str_contains(strtolower($existing->getContent()), 'dummy')) {
                    $existing->setContent($body);
                    if ($existing->getPublishedAt() === null) {
                        $existing->publishAt(new \DateTimeImmutable());
                    }
                    $this->articleRepository->save($existing);
                }
                $article = $existing;
                continue;
            }

            $article = new Article();
            $article->setTitle($title);
            $article->setContent($body);
            $article->setCategory($categories[$index % count($categories)]);
            $article->setWriter($index % 2 === 0 ? $admin : $ngo);
            $article->setCreatedBy($article->getWriter());
            $article->publishAt(new \DateTimeImmutable());
            $this->articleRepository->save($article);
        }

        if ($article !== null) {
            $this->articleRepository->save($article, true);
        }

        $io->success('Showcase articles are in place.');

        return Command::SUCCESS;
    }
}
