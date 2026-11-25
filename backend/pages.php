<?php
/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */

require_once __DIR__ . '/profile.php';

function pageResponse(int $status, array $data): void
{
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function pagePlayer(array $player): array
{
    return [
        'id' => (int) $player['id'], 'name' => $player['name'],
        'display_id' => playerDisplayId((int) $player['id']),
        'image_url' => $player['profile_image'] ? '../backend/profile.php?action=image' : null
    ];
}

function pageGame(array $game): array
{
    // Never serialize raw progress/results: they can contain private puzzle state.
    return array_intersect_key($game, array_flip([
        'game_id', 'completed', 'complete', 'passed', 'best', 'overall_points',
        'no_hints_passes', 'progress_conflict', 'conflict_message'
    ]));
}

header('Cache-Control: no-store');
if (!isLoggedIn()) pageResponse(401, ['message' => 'Please log in first.']);
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
