<?php

namespace App\Command;

use App\Service\PedidoManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:facturar-pendientes',
    description: 'Factura todos los pedidos en estado pendiente',
)]
class FacturarPendientesCommand extends Command
{
    public function __construct(private PedidoManager $pedidoManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $totalFacturados = $this->pedidoManager->facturarPendientes();

        $io->success("Proceso completado: se han facturado $totalFacturados pedidos.");

        return Command::SUCCESS;
    }
}
