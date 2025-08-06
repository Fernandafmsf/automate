<?php

$baseDir = __DIR__ . '/database/seeders/prefeituras';

$totalArquivosAlterados = 0;
$totalOcorrenciasEncontradas = 0;
$totalOcorrenciasRemovidas = 0;

function processDirectory($dir) {
    global $totalArquivosAlterados, $totalOcorrenciasEncontradas, $totalOcorrenciasRemovidas;

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        // Verifica se é um arquivo PHP dentro de uma pasta 'Processos'
        if (
            $file->isFile() &&
            $file->getExtension() === 'php' &&
            preg_match('/(\/|\\\)Processos(\/|\\\)/i', $file->getPath())
        ) {
            [$ocorrenciasEncontradas, $ocorrenciasRemovidas, $alterado] = processFile($file->getPathname());

            $totalOcorrenciasEncontradas += $ocorrenciasEncontradas;
            $totalOcorrenciasRemovidas += $ocorrenciasRemovidas;

            if ($alterado) {
                $totalArquivosAlterados++;
            }
        }
    }
}

function processFile($filePath) {
    echo "Processando: $filePath\n";

    $content = file_get_contents($filePath);

    if ($content === false) {
        echo "Erro ao ler o arquivo: $filePath\n";
        return [0, 0, false];
    }

    // Conta quantas vzs a regra aparece no arquivo
    preg_match_all('/Regra::MOSTRAR_NA_ANALISE\s*=>\s*true/', $content, $matches);
    $ocorrenciasEncontradas = count($matches[0]);

    if ($ocorrenciasEncontradas > 0) {
        echo "-> Ocorrências encontradas: $ocorrenciasEncontradas\n";

        // Remove todas as ocorrências da regra
        $newContent = preg_replace(
            '/\s*Regra::MOSTRAR_NA_ANALISE\s*=>\s*true\s*,?/m',
            '',
            $content,
            -1,
            $ocorrenciasRemovidas
        );

        if ($ocorrenciasRemovidas > 0) {
            file_put_contents($filePath, $newContent);
            echo "-> Ocorrências removidas: $ocorrenciasRemovidas\n";
            return [$ocorrenciasEncontradas, $ocorrenciasRemovidas, true];
        } else {
            echo "-> Nenhuma ocorrência removida.\n";
            return [$ocorrenciasEncontradas, 0, false];
        }
    } else {
        echo "-> Nenhuma ocorrência encontrada.\n";
        return [0, 0, false];
    }
}

if (!is_dir($baseDir)) {
    exit("Diretório não encontrado: $baseDir\n");
}

processDirectory($baseDir);

echo "\n========== RESUMO ==========\n";
echo "Arquivos alterados: $totalArquivosAlterados\n";
echo "Ocorrências da regra encontradas: $totalOcorrenciasEncontradas\n";
echo "Ocorrências removidas: $totalOcorrenciasRemovidas\n";
echo "============================\n";
