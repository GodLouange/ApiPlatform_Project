<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Commande;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * À la création d'une commande :
 *  - le serveur connecté est attribué automatiquement,
 *  - la date de création et le statut "en_preparation" sont déjà remplis par le constructeur de Commande.
 *
 * @implements ProcessorInterface<Commande, Commande>
 */
final class CommandeCreateProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($data instanceof Commande) {
            $user = $this->security->getUser();
            if ($user instanceof User) {
                $data->setServeur($user);
            }
            $data->setStatut(Commande::STATUT_EN_PREPARATION);
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
