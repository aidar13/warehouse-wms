<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Command\CreateLocation;
use App\Domain\Entity\Location;
use App\Domain\Exception\DuplicateEntity;
use App\Domain\Repository\LocationRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final readonly class CreateLocationHandler
{
    public function __construct(private LocationRepositoryInterface $locations)
    {
    }

    public function __invoke(CreateLocation $command): Location
    {
        if ($this->locations->findByCode($command->code) !== null) {
            throw DuplicateEntity::make('Location', $command->code);
        }

        $location = new Location($command->code, $command->description);
        $this->locations->add($location);

        return $location;
    }
}
