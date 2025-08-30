<?php

namespace App\Services\SAS\Parsers;

class SASParser
{
    /**
     * Parse SAS code and return an Abstract Syntax Tree.
     */
    public function parse(string $content): array
    {
        $lines = explode("\n", $content);
        $ast = [
            'lines' => $lines,
            'line_count' => count($lines),
            'tokens' => $this->tokenize($content),
            'data_steps' => $this->extractDataSteps($content),
            'proc_steps' => $this->extractProcSteps($content),
            'macros' => $this->extractMacros($content),
            'variables' => $this->extractVariables($content),
            'comments' => $this->extractComments($content),
        ];

        return $ast;
    }

    /**
     * Tokenize SAS code into basic tokens.
     */
    private function tokenize(string $content): array
    {
        $tokens = [];
        $pattern = '/\b(data|proc|run|quit|%macro|%mend|if|then|else|do|end|where|by|var|keep|drop|length|format|label)\b|[;,(){}=]/i';
        
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);
        
        foreach ($matches[0] as $match) {
            $tokens[] = [
                'type' => $this->getTokenType($match[0]),
                'value' => $match[0],
                'position' => $match[1],
                'line' => substr_count(substr($content, 0, $match[1]), "\n") + 1,
            ];
        }
        
        return $tokens;
    }

    /**
     * Extract DATA steps from SAS code.
     */
    private function extractDataSteps(string $content): array
    {
        $dataSteps = [];
        $pattern = '/data\s+([^;]+);(.+?)(?=(?:data\s|proc\s|%macro|\z))/is';
        
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);
        
        foreach ($matches[0] as $index => $match) {
            $dataSteps[] = [
                'dataset' => trim($matches[1][$index][0]),
                'content' => $match[0],
                'start_position' => $match[1],
                'line_number' => substr_count(substr($content, 0, $match[1]), "\n") + 1,
            ];
        }
        
        return $dataSteps;
    }

    /**
     * Extract PROC steps from SAS code.
     */
    private function extractProcSteps(string $content): array
    {
        $procSteps = [];
        $pattern = '/proc\s+(\w+)(.+?)(?:run|quit)\s*;/is';
        
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);
        
        foreach ($matches[0] as $index => $match) {
            $procSteps[] = [
                'procedure' => strtolower(trim($matches[1][$index][0])),
                'content' => $match[0],
                'start_position' => $match[1],
                'line_number' => substr_count(substr($content, 0, $match[1]), "\n") + 1,
            ];
        }
        
        return $procSteps;
    }

    /**
     * Extract macro definitions from SAS code.
     */
    private function extractMacros(string $content): array
    {
        $macros = [];
        $pattern = '/%macro\s+(\w+)([^;]*);(.+?)%mend\s*(?:\1)?\s*;/is';
        
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);
        
        foreach ($matches[0] as $index => $match) {
            $macros[] = [
                'name' => trim($matches[1][$index][0]),
                'parameters' => $this->parseMacroParameters(trim($matches[2][$index][0])),
                'content' => $match[0],
                'body' => trim($matches[3][$index][0]),
                'start_position' => $match[1],
                'line_number' => substr_count(substr($content, 0, $match[1]), "\n") + 1,
            ];
        }
        
        return $macros;
    }

    /**
     * Extract variable references from SAS code.
     */
    private function extractVariables(string $content): array
    {
        $variables = [];
        
        // Extract variables from various contexts
        $patterns = [
            '/\b([a-zA-Z_]\w*)\s*=/' => 'assignment',
            '/keep\s+([^;]+);/' => 'keep_statement',
            '/drop\s+([^;]+);/' => 'drop_statement',
            '/var\s+([^;]+);/' => 'var_statement',
        ];
        
        foreach ($patterns as $pattern => $context) {
            preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);
            
            foreach ($matches[1] as $match) {
                $varNames = preg_split('/\s+/', trim($match[0]));
                foreach ($varNames as $varName) {
                    if (!empty($varName) && !in_array($varName, ['by', 'where', 'if'])) {
                        $variables[] = [
                            'name' => $varName,
                            'context' => $context,
                            'position' => $match[1],
                            'line_number' => substr_count(substr($content, 0, $match[1]), "\n") + 1,
                        ];
                    }
                }
            }
        }
        
        return array_unique($variables, SORT_REGULAR);
    }

    /**
     * Extract comments from SAS code.
     */
    private function extractComments(string $content): array
    {
        $comments = [];
        
        // Single-line comments (* ... *)
        $pattern1 = '/\*(.+?)\*/s';
        preg_match_all($pattern1, $content, $matches1, PREG_OFFSET_CAPTURE);
        
        foreach ($matches1[0] as $match) {
            $comments[] = [
                'type' => 'block',
                'content' => $match[0],
                'position' => $match[1],
                'line_number' => substr_count(substr($content, 0, $match[1]), "\n") + 1,
            ];
        }
        
        // Line comments (/* ... */)
        $pattern2 = '/\/\*(.+?)\*\//s';
        preg_match_all($pattern2, $content, $matches2, PREG_OFFSET_CAPTURE);
        
        foreach ($matches2[0] as $match) {
            $comments[] = [
                'type' => 'line',
                'content' => $match[0],
                'position' => $match[1],
                'line_number' => substr_count(substr($content, 0, $match[1]), "\n") + 1,
            ];
        }
        
        return $comments;
    }

    /**
     * Parse macro parameters.
     */
    private function parseMacroParameters(string $paramString): array
    {
        if (empty($paramString)) {
            return [];
        }
        
        $params = [];
        $paramParts = explode(',', $paramString);
        
        foreach ($paramParts as $param) {
            $param = trim($param);
            if (strpos($param, '=') !== false) {
                [$name, $default] = explode('=', $param, 2);
                $params[] = [
                    'name' => trim($name),
                    'default' => trim($default),
                    'required' => false,
                ];
            } else {
                $params[] = [
                    'name' => $param,
                    'default' => null,
                    'required' => true,
                ];
            }
        }
        
        return $params;
    }

    /**
     * Get token type.
     */
    private function getTokenType(string $token): string
    {
        $keywords = ['data', 'proc', 'run', 'quit', 'if', 'then', 'else', 'do', 'end', 'where', 'by'];
        $macroKeywords = ['%macro', '%mend'];
        $operators = ['=', '+', '-', '*', '/', '<', '>', '<=', '>=', '==', '!='];
        $delimiters = [';', ',', '(', ')', '{', '}'];
        
        $lowerToken = strtolower($token);
        
        if (in_array($lowerToken, $keywords)) {
            return 'keyword';
        } elseif (in_array($lowerToken, $macroKeywords)) {
            return 'macro_keyword';
        } elseif (in_array($token, $operators)) {
            return 'operator';
        } elseif (in_array($token, $delimiters)) {
            return 'delimiter';
        } else {
            return 'identifier';
        }
    }
}