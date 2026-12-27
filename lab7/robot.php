<?php
declare(strict_types=1);

// Карта по умолчанию из starter.php
$map = ['#######', '#S...G#', '#######'];

// 0 = вверх (север), 1 = вправо (восток), 2 = вниз (юг), 3 = влево (запад)
$directions = [[-1, 0], [0, 1], [1, 0], [0, -1]];

function turnRobot(int $direction, int $quarterTurns): int {
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}

function canStep(array $map, int $row, int $col): bool {
    if ($row < 0 || $row >= count($map)) {
        return false;
    }
    if (!isset($map[$row]) || $col < 0 || $col >= strlen($map[$row])) {
        return false;
    }
    return $map[$row][$col] !== '#';
}

function atGoal(array $position, array $goal): bool {
    return $position === $goal;
}

function validateMap(array $lines): array {
    if ($lines === [] || !is_string($lines[0]) || $lines[0] === '') {
        throw new InvalidArgumentException('Empty map');
    }

    $width = strlen($lines[0]);
    $starts = [];
    $goals = [];

    foreach ($lines as $r => $line) {
        if (!is_string($line) || strlen($line) !== $width) {
            throw new InvalidArgumentException('Map must be rectangular ASCII');
        }
        if (preg_match('/[^#.SG]/', $line)) {
            throw new InvalidArgumentException('Map must contain only # . S G');
        }
        for ($c = 0; $c < $width; $c++) {
            if ($line[$c] === 'S') {
                $starts[] = [$r, $c];
            }
            if ($line[$c] === 'G') {
                $goals[] = [$r, $c];
            }
        }
    }

    if (count($starts) !== 1 || count($goals) !== 1) {
        throw new InvalidArgumentException('Exactly one S and one G are required');
    }

    return [
        'grid' => $lines,
        'start' => $starts[0],
        'goal' => $goals[0],
    ];
}

function runRightHand(array $lines, int $direction = 1): array {
    global $directions;

    $maze = validateMap($lines);
    $grid = $maze['grid'];
    $goal = $maze['goal'];
    $pos = $maze['start'];

    $path = [$pos];
    $states = [];
    $checks = 0;

    while (true) {
        if (atGoal($pos, $goal)) {
            return [
                'status' => 'found',
                'path' => $path,
                'moves' => count($path) - 1,
                'processed' => count($states),
                'checks' => $checks,
            ];
        }

        $state = $pos[0] . ',' . $pos[1] . ',' . $direction;
        if (isset($states[$state])) {
            return [
                'status' => 'cycle',
                'path' => $path,
                'moves' => count($path) - 1,
                'processed' => count($states),
                'checks' => $checks,
            ];
        }
        $states[$state] = true;

        $moved = false;
        // Порядок: направо, прямо, налево, назад
        foreach ([1, 0, -1, 2] as $rotation) {
            $nextDir = turnRobot($direction, $rotation);
            $nextRow = $pos[0] + $directions[$nextDir][0];
            $nextCol = $pos[1] + $directions[$nextDir][1];
            $checks++;

            if (canStep($grid, $nextRow, $nextCol)) {
                $direction = $nextDir;
                $pos = [$nextRow, $nextCol];
                $path[] = $pos;
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            return [
                'status' => 'trapped',
                'path' => $path,
                'moves' => count($path) - 1,
                'processed' => count($states),
                'checks' => $checks,
            ];
        }
    }
}

function printRobotResult(string $label, array $result): void {
    echo "=== $label ===\n";
    echo "status: {$result['status']}\n";
    echo "moves: " . ($result['moves'] ?? 'null') . "\n";
    echo "checks: {$result['checks']}\n";
    echo "path: " . json_encode($result['path'], JSON_UNESCAPED_UNICODE) . "\n\n";
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $arg = $argv[1] ?? null;

    if ($arg !== null) {
        $lines = @file($arg, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            fwrite(STDERR, "Cannot read file: $arg\n");
            exit(1);
        }

        try {
            $rh = runRightHand($lines, 1);
            printRobotResult("right_hand ($arg)", $rh);

            if (file_exists(__DIR__ . '/maze.php')) {
                require_once __DIR__ . '/maze.php';
                $bfs = bfs(parseMaze($lines));
                echo "=== bfs ($arg) ===\n";
                echo "status: {$bfs['status']}\n";
                echo "moves: " . ($bfs['moves'] ?? 'null') . "\n";
                echo "checks: {$bfs['checks']}\n";
                echo "path: " . json_encode($bfs['path'], JSON_UNESCAPED_UNICODE) . "\n\n";
            }
        } catch (InvalidArgumentException $e) {
            fwrite(STDERR, 'Invalid input: ' . $e->getMessage() . PHP_EOL);
            exit(2);
        }
    } else {
        try {
            $result = runRightHand($map, 1);
            printRobotResult('starter map', $result);
        } catch (InvalidArgumentException $e) {
            fwrite(STDERR, 'Invalid input: ' . $e->getMessage() . PHP_EOL);
            exit(2);
        }
    }
}
