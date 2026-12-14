<?php
declare(strict_types = 1);
namespace Habeuk\HbkSymfony;

use Habeuk\HbkSymfony\Enum\RoleInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class HbkSymfonyBundle extends AbstractBundle {

  /**
   * Declare le mapping Doctrine des #[ORM\MappedSuperclass] du socle
   * (AbstractBaseEntity, BaseUser...).
   *
   * Sans cette declaration, le namespace "Habeuk\HbkSymfony\Shared\Doctrine"
   * ne correspond a aucun driver de MappingDriverChain et Doctrine retombe
   * sur le driver par defaut (celui de l'application). Pour une classe
   * herite via une seule classe de base (ex: User extends BaseUser), ce repli
   * fonctionne par chance. Mais des qu'une entite etend une MappedSuperclass
   * d'un AUTRE bundle qui etend elle-meme AbstractBaseEntity (chaine a deux
   * niveaux, ex: Location extends AliasEntitiesBase extends
   * AbstractBaseEntity), le champ "id" hérité se retrouve mappé deux fois et
   * Doctrine leve "Duplicate definition of column 'id'". Voir le mapping
   * equivalent dans habeuk/url-alias-bundle (UrlAliasBundle::prependExtension)
   * qui souffrait du meme manque pour AliasEntitiesBase.
   *
   * {@inheritdoc}
   * @see \Symfony\Component\HttpKernel\Bundle\AbstractBundle::prependExtension()
   */
  public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void {
    $builder->prependExtensionConfig('doctrine', [
      'orm' => [
        'mappings' => [
          'HbkSymfony' => [
            'type' => 'attribute',
            'dir' => \dirname(__DIR__) . '/src/Shared/Doctrine',
            'prefix' => 'Habeuk\HbkSymfony\Shared\Doctrine',
            'is_bundle' => false,
          ],
        ],
      ],
    ]);
  }

  public function configure(DefinitionConfigurator $definition): void {
    $definition->rootNode()
    ->children()
    ->scalarNode('role_class')
    ->defaultValue('App\Enum\Role')
    ->info('FQCN de la classe implémentant RoleInterface')
    ->validate()
    ->ifTrue(static fn (string $v): bool => ! is_subclass_of($v, RoleInterface::class))
    ->thenInvalid('La classe "%s" est introuvable ou n\'implémente pas ' . RoleInterface::class)
    ->end()
    ->end()
    ->arrayNode('email_notification')
    ->info('Configuration de l\'expéditeur des emails')
    ->addDefaultsIfNotSet()
    ->children()
    ->scalarNode('email_value')
    ->defaultValue('no-reply@example.com')
    ->cannotBeEmpty()
    ->end()
    ->scalarNode('email_name')
    ->defaultValue('Mon Application')
    ->cannotBeEmpty()
    ->end()
    ->end()
    ->end()
    ->end();
  }

  /**
   *
   * @param array<mixed> $config
   */
  public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void {
    $container->parameters()->set('hbk_symfony.role_class', $config['role_class']);
    $container->parameters()->set('email_notification', $config['email_notification']);

    // Une seule source de vérité : services.yaml
    $container->import('../config/services.yaml');
  }
}