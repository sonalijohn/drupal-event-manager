<?php

namespace Drupal\event_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;

class EventController extends ControllerBase {

  public function eventsPage(): array {
    $nids = \Drupal::entityQuery('node')
      ->condition('type', 'event')
      ->condition('status', 1)
      ->sort('field_event_date', 'ASC')
      ->accessCheck(TRUE)
      ->execute();

    $nodes = Node::loadMultiple($nids);
    $events = [];

    foreach ($nodes as $node) {
      $reg = $node->get('field_event_registration_url')->uri ?? '';
      $events[] = [
        'title'            => $node->getTitle(),
        'url'              => $node->toUrl()->toString(),
        'date'             => $node->get('field_event_date')->value,
        'location'         => $node->get('field_event_location')->value,
        'registration_url' => $reg,
      ];
    }

    return [
      '#theme'     => 'event_manager_list',
      '#events'    => $events,
      '#attached'  => ['library' => ['event_manager/event_styles']],
    ];
  }

}
