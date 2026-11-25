<?php
/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */

// Open Trivia Database (https://opentdb.com/), CC BY-SA 4.0
// https://creativecommons.org/licenses/by-sa/4.0/ — text decoded and options shuffled.
// Trivia retrieval and normalization implemented with OpenAI Codex assistance.
function fetchTriviaQuestions(string $difficulty): array
{
    if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
        throw new InvalidArgumentException('Invalid difficulty.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Trivia service unavailable.');
    }
    $url = 'https://opentdb.com/api.php?' . http_build_query([
        'amount' => 4, 'category' => 18, 'difficulty' => $difficulty, 'type' => 'multiple'
    ]);
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2
    ]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($response === false || $status !== 200) {
        throw new RuntimeException('Trivia request failed.');
    }
    return normalizeTriviaQuestions(json_decode($response, true, 512, JSON_THROW_ON_ERROR), $difficulty);
}

function normalizeTriviaQuestions(mixed $data, string $difficulty): array
{
    if (!is_array($data) || ($data['response_code'] ?? null) !== 0 ||
        !is_array($data['results'] ?? null) || !array_is_list($data['results']) || count($data['results']) !== 4) {
        throw new RuntimeException('Invalid Trivia response.');
    }
    $questions = [];
    foreach ($data['results'] as $item) {
        if (!is_array($item) || ($item['category'] ?? null) !== 'Science: Computers' ||
            ($item['difficulty'] ?? null) !== $difficulty || ($item['type'] ?? null) !== 'multiple' ||
            !is_array($item['incorrect_answers'] ?? null) || !array_is_list($item['incorrect_answers']) ||
            count($item['incorrect_answers']) !== 3) {
            throw new RuntimeException('Invalid Trivia question.');
        }
        $text = triviaText($item['question'] ?? null);
        $correct = triviaText($item['correct_answer'] ?? null);
        $options = array_merge([$correct], array_map('triviaText', $item['incorrect_answers']));
        if (count(array_unique(array_map('strtolower', $options))) !== 4) {
            throw new RuntimeException('Duplicate Trivia answers.');
        }
        $id = hash('sha256', strtolower(preg_replace('/\s+/u', ' ', $text)));
        if (in_array($id, array_column($questions, 'id'), true)) {
            throw new RuntimeException('Duplicate Trivia questions.');
        }
        shuffle($options);
        $questions[] = ['id' => $id, 'question' => $text, 'options' => $options,
            'answer' => array_search($correct, $options, true)];
    }
    return $questions;
}

function triviaText(mixed $value): string
{
    if (!is_string($value) || preg_match('//u', $value) !== 1) {
        throw new RuntimeException('Invalid Trivia text.');
    }
    $text = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($text === '') throw new RuntimeException('Empty Trivia text.');
    return $text;
}
