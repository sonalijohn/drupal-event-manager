<?php

namespace Drupal\event_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\Entity\Node;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class EventApiController extends ControllerBase {

  private function serialize(Node $node): array {
    return [
      'id'               => (int) $node->id(),
      'title'            => $node->getTitle(),
      'date'             => $node->get('field_event_date')->value,
      'location'         => $node->get('field_event_location')->value,
      'body'             => $node->get('body')->value,
      'registration_url' => $node->get('field_event_registration_url')->uri,
      'created'          => date('c', $node->getCreatedTime()),
    ];
  }

  public function getEvents(): JsonResponse {
    $nids = \Drupal::entityQuery('node')
      ->condition('type', 'event')
      ->condition('status', 1)
      ->sort('field_event_date', 'ASC')
      ->accessCheck(TRUE)
      ->execute();

    $events = array_values(array_map([$this, 'serialize'], Node::loadMultiple($nids)));
    return new JsonResponse(['data' => $events, 'count' => count($events)]);
  }

  public function getEvent(int $id): JsonResponse {
    $node = Node::load($id);
    if (!$node || $node->bundle() !== 'event') {
      return new JsonResponse(['error' => 'Event not found.'], 404);
    }
    return new JsonResponse(['data' => $this->serialize($node)]);
  }

  public function createEvent(Request $request): JsonResponse {
    $data = json_decode($request->getContent(), TRUE);
    if (empty($data['title'])) {
      return new JsonResponse(['error' => 'title is required.'], 422);
    }
    $node = Node::create([
      'type'                         => 'event',
      'title'                        => $data['title'],
      'status'                       => 1,
      'field_event_date'             => $data['date'] ?? NULL,
      'field_event_location'         => $data['location'] ?? NULL,
      'body'                         => ['value' => $data['body'] ?? '', 'format' => 'basic_html'],
      'field_event_registration_url' => ['uri' => $data['registration_url'] ?? NULL],
    ]);
    $node->save();
    return new JsonResponse(['data' => $this->serialize($node), 'message' => 'Event created.'], 201);
  }

  public function deleteEvent(int $id): JsonResponse {
    $node = Node::load($id);
    if (!$node || $node->bundle() !== 'event') {
      return new JsonResponse(['error' => 'Event not found.'], 404);
    }
    $node->delete();
    return new JsonResponse(['message' => 'Event deleted.']);
  }

}
