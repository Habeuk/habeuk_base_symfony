<?php
declare(strict_types = 1);
namespace Habeuk\HbkSymfony\EntityPolicy\Contract;

use Habeuk\HbkSymfony\Enum\PermissionEnum;
use Habeuk\HbkSymfony\Shared\Doctrine\BaseUser;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Point d'extension de la règle « propriétaire » du contrôle d'accès (portées PERSONAL
 * et GLOBAL avec requireOwnership).
 *
 * Par défaut, seule la personne qui a créé la ressource (OwnerInterface::isOwner) peut
 * la consulter ou la modifier. Une application peut partager une ressource avec d'autres
 * comptes (membres d'une équipe, d'une organisation…) en fournissant un résolveur : il est
 * consulté avant la règle par défaut.
 */
#[AutoconfigureTag(self::TAG)]
interface OwnershipResolverInterface {

  public const TAG = 'hbk_symfony.ownership_resolver';

  public function supports(object $entity): bool;

  /**
   * true : accès accordé ; false : refusé ; null : pas d'avis (règle par défaut).
   */
  public function isGranted(object $entity, BaseUser $user, PermissionEnum $action): ?bool;
}
