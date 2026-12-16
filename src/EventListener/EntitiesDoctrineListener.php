<?php
declare(strict_types = 1);
namespace Habeuk\HbkSymfony\EventListener;

use Habeuk\HbkSymfony\Contract\RecordsEventsInterface;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;

#[AsDoctrineListener(Events::onFlush)]
#[AsDoctrineListener(Events::postFlush)]
class EntitiesDoctrineListener {
  
  /**
   * Entités collectées pendant le onFlush, traitées au postFlush.
   *
   * @var list<RecordsEventsInterface>
   */
  private array $collectedEntities = [];
  
  public function __construct(private readonly EventDispatcherInterface $dispatcher) {}
  
  /**
   * capturer les entités modifiées
   *
   * @param OnFlushEventArgs $event
   */
  public function onFlush(OnFlushEventArgs $event): void {
    $em = $event->getObjectManager();
    $uow = $em->getUnitOfWork();
    // On collecte les données pour l'insert.
    foreach ($uow->getScheduledEntityInsertions() as $entity) {
      if ($entity instanceof RecordsEventsInterface)
        $this->collectedEntities[] = $entity;
    }
    
    // On collecte les données pour update.
    foreach ($uow->getScheduledEntityUpdates() as $entity) {
      if ($entity instanceof RecordsEventsInterface)
        $this->collectedEntities[] = $entity;
    }
  }
  
  /**
   * On envoit chaque entites dans le bus d’événements Symfony.
   *
   * @param PostFlushEventArgs $args
   */
  public function postFlush(PostFlushEventArgs $args): void {
    // On détache la liste AVANT de distribuer : un listener peut relancer un
    // flush (ex. génération d'alias), dont le postFlush imbriqué vidait la
    // liste en cours de parcours et consommait les événements des entités
    // suivantes ; seuls les événements de la première entité étaient traités.
    $entities = $this->collectedEntities;
    $this->collectedEntities = [];
    foreach ($entities as $entity) {
      $events = $entity->pullDomainEvents();
      foreach ($events as $event) {
        $this->dispatcher->dispatch($event);
      }
    }
  }
}
