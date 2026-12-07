<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Commande;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Actions sur une commande existante (aucun body nécessaire) :
 *  - PATCH /api/commandes/{id}/payer     (serveur) : statut -> payee
 *  - PATCH /api/commandes/{id}/attribuer (barman)  : barman -> barman connecté
 *  - PATCH /api/commandes/{id}/prete     (barman)  : statut -> prete (et s'attribue la commande si personne ne l'a prise)
 *
 * @implements ProcessorInterface<Commande, Commande>
 */
final class CommandeStatutProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (!$data instanceof Commande) {
            return $data;
        }

        $user = $this->security->getUser();
        $userId = $user instanceof User ? $user->getId() : null;

        switch ($operation->getName()) {
            case 'commande_payer':
                $data->setStatut(Commande::STATUT_PAYEE);
                break;

            case 'commande_attribuer':
                if ($user instanceof User) {
                    $data->setBarman($user);
                }
                break;

            case 'commande_prete':
                // Un barman ne peut pas terminer une commande qu'un autre barman s'est attribuée
                if (null !== $data->getBarman() && $data->getBarman()->getId() !== $userId) {
                    throw new AccessDeniedHttpException('Cette commande est attribuée à un autre barman.');
                }
                if (null === $data->getBarman() && $user instanceof User) {
                    $data->setBarman($user);
                }
                $data->setStatut(Commande::STATUT_PRETE);
                break;
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
