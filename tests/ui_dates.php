<?php
declare(strict_types=1);
require __DIR__.'/../app/common.php';
restore_exception_handler();
if (localDate('2026-12-06 01:00:00') !== '05/12/2026 22:00') throw new RuntimeException('Dia local incorreto');
if (localDate(null) !== 'Sem registro') throw new RuntimeException('Estado vazio incorreto');
if (localDate('2026-12-06 03:00:00','d/m/Y') !== '06/12/2026') throw new RuntimeException('Meia-noite local incorreta');
echo "Datas da interface: OK\n";
