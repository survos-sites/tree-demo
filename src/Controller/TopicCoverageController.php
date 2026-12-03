<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\TopicRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class TopicCoverageController extends AbstractController
{
    #[Route('/topic/pressia-results', name: 'topic_pressia_results', methods: ['GET'])]
    public function __invoke(Request $request, TopicRepository $topics, HttpClientInterface $client): Response
    {
        $topic = $topics->findOneBy(['code' => $request->query->getString('code')]);
        if (!$topic) {
            throw $this->createNotFoundException('Unknown IPTC topic.');
        }

        $stories = [];
        $available = true;
        try {
            $data = $client->request('GET', 'https://pressia.org/api/projects/tobacco/search', [
                'query' => ['q' => $topic->getName()],
                'max_duration' => 5,
            ])->toArray();
            $available = isset($data['results']) && is_array($data['results']);
            foreach (array_slice($available ? $data['results'] : [], 0, 5) as $hit) {
                $url = $hit['url'] ?? '';
                if (!empty($hit['headline']) && filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true)) {
                    $stories[] = ['headline' => $hit['headline'], 'url' => $url];
                }
            }
        } catch (ExceptionInterface) {
            $available = false;
        }

        return $this->render('topic/_coverage.html.twig', [
            'topic' => $topic,
            'stories' => $stories,
            'available' => $available,
        ])->setPublic()->setMaxAge($available ? 300 : 10);
    }
}
