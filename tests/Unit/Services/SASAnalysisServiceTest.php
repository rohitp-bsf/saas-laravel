<?php

namespace Tests\Unit\Services;

use App\Services\SASAnalysisService;
use App\Services\SAS\Parsers\SASParser;
use App\Services\RuleEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Mockery;

class SASAnalysisServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SASAnalysisService $service;
    protected $mockParser;
    protected $mockRuleEngine;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->mockParser = Mockery::mock(SASParser::class);
        $this->mockRuleEngine = Mockery::mock(RuleEngineService::class);
        
        $this->service = new SASAnalysisService($this->mockParser, $this->mockRuleEngine);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function it_can_analyze_sas_code()
    {
        $sasCode = "
            data test;
                set input_data;
                if age > 18 then adult = 'Yes';
                else adult = 'No';
            run;
        ";

        $mockAST = [
            'type' => 'data_step',
            'name' => 'test',
            'statements' => [
                ['type' => 'set', 'dataset' => 'input_data'],
                ['type' => 'if_then', 'condition' => 'age > 18', 'action' => "adult = 'Yes'"],
                ['type' => 'else', 'action' => "adult = 'No'"],
            ]
        ];

        $mockFindings = [
            [
                'rule_code' => 'SAS001',
                'message' => 'Use consistent indentation',
                'line_number' => 3,
                'severity' => 'warning',
                'suggestion' => 'Indent code blocks consistently'
            ]
        ];

        $this->mockParser
            ->shouldReceive('parse')
            ->once()
            ->with($sasCode)
            ->andReturn($mockAST);

        $this->mockRuleEngine
            ->shouldReceive('analyzeCode')
            ->once()
            ->with($mockAST, 'test.sas')
            ->andReturn($mockFindings);

        $result = $this->service->analyzeCode($sasCode, 'test.sas');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('findings', $result);
        $this->assertArrayHasKey('ast', $result);
        $this->assertEquals($mockFindings, $result['findings']);
        $this->assertEquals($mockAST, $result['ast']);
    }

    /** @test */
    public function it_handles_parsing_errors_gracefully()
    {
        $invalidSasCode = "
            data test
                // Missing semicolon and run statement
        ";

        $this->mockParser
            ->shouldReceive('parse')
            ->once()
            ->with($invalidSasCode)
            ->andThrow(new \Exception('Syntax error at line 2'));

        $result = $this->service->analyzeCode($invalidSasCode, 'test.sas');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('findings', $result);
        $this->assertArrayHasKey('error', $result);
        $this->assertCount(1, $result['findings']);
        $this->assertEquals('PARSE_ERROR', $result['findings'][0]['rule_code']);
        $this->assertStringContains('Syntax error', $result['findings'][0]['message']);
    }

    /** @test */
    public function it_can_analyze_multiple_files()
    {
        $files = [
            'data_prep.sas' => "data clean; set raw; run;",
            'analysis.sas' => "proc freq data=clean; tables category; run;",
            'reporting.sas' => "proc print data=clean; run;"
        ];

        $expectedResults = [];
        foreach ($files as $filename => $content) {
            $mockAST = ['type' => 'program', 'statements' => []];
            $mockFindings = [
                [
                    'rule_code' => 'SAS001',
                    'message' => 'Sample finding',
                    'line_number' => 1,
                    'severity' => 'info'
                ]
            ];

            $this->mockParser
                ->shouldReceive('parse')
                ->once()
                ->with($content)
                ->andReturn($mockAST);

            $this->mockRuleEngine
                ->shouldReceive('analyzeCode')
                ->once()
                ->with($mockAST, $filename)
                ->andReturn($mockFindings);

            $expectedResults[$filename] = [
                'findings' => $mockFindings,
                'ast' => $mockAST
            ];
        }

        $results = $this->service->analyzeMultipleFiles($files);

        $this->assertIsArray($results);
        $this->assertCount(3, $results);
        $this->assertEquals($expectedResults, $results);
    }

    /** @test */
    public function it_validates_sas_file_extensions()
    {
        $validFiles = [
            'test.sas' => 'data test; run;',
            'analysis.SAS' => 'proc freq; run;'
        ];

        $invalidFiles = [
            'test.txt' => 'some text',
            'script.py' => 'print("hello")'
        ];

        foreach ($validFiles as $filename => $content) {
            $this->mockParser
                ->shouldReceive('parse')
                ->once()
                ->andReturn(['type' => 'program']);

            $this->mockRuleEngine
                ->shouldReceive('analyzeCode')
                ->once()
                ->andReturn([]);
        }

        $results = $this->service->analyzeMultipleFiles($validFiles);
        $this->assertCount(2, $results);

        $results = $this->service->analyzeMultipleFiles($invalidFiles);
        $this->assertCount(0, $results);
    }

    /** @test */
    public function it_generates_summary_statistics()
    {
        $findings = [
            [
                'rule_code' => 'SAS001',
                'severity' => 'error',
                'line_number' => 1
            ],
            [
                'rule_code' => 'SAS002',
                'severity' => 'warning',
                'line_number' => 5
            ],
            [
                'rule_code' => 'SAS003',
                'severity' => 'warning',
                'line_number' => 10
            ],
            [
                'rule_code' => 'SAS004',
                'severity' => 'info',
                'line_number' => 15
            ]
        ];

        $summary = $this->service->generateSummary($findings, ['test.sas']);

        $this->assertIsArray($summary);
        $this->assertEquals(1, $summary['files_analyzed']);
        $this->assertEquals(4, $summary['total_findings']);
        $this->assertEquals(1, $summary['error_count']);
        $this->assertEquals(2, $summary['warning_count']);
        $this->assertEquals(1, $summary['info_count']);
    }

    /** @test */
    public function it_determines_overall_result_based_on_findings()
    {
        // Test with errors - should be 'failed'
        $findingsWithErrors = [
            ['severity' => 'error'],
            ['severity' => 'warning']
        ];
        $result = $this->service->determineOverallResult($findingsWithErrors);
        $this->assertEquals('failed', $result);

        // Test with only warnings - should be 'warning'
        $findingsWithWarnings = [
            ['severity' => 'warning'],
            ['severity' => 'info']
        ];
        $result = $this->service->determineOverallResult($findingsWithWarnings);
        $this->assertEquals('warning', $result);

        // Test with only info - should be 'passed'
        $findingsWithInfo = [
            ['severity' => 'info']
        ];
        $result = $this->service->determineOverallResult($findingsWithInfo);
        $this->assertEquals('passed', $result);

        // Test with no findings - should be 'passed'
        $noFindings = [];
        $result = $this->service->determineOverallResult($noFindings);
        $this->assertEquals('passed', $result);
    }

    /** @test */
    public function it_filters_findings_by_severity()
    {
        $allFindings = [
            ['severity' => 'error', 'rule_code' => 'SAS001'],
            ['severity' => 'warning', 'rule_code' => 'SAS002'],
            ['severity' => 'info', 'rule_code' => 'SAS003'],
            ['severity' => 'error', 'rule_code' => 'SAS004'],
        ];

        $errors = $this->service->filterFindingsBySeverity($allFindings, 'error');
        $warnings = $this->service->filterFindingsBySeverity($allFindings, 'warning');
        $info = $this->service->filterFindingsBySeverity($allFindings, 'info');

        $this->assertCount(2, $errors);
        $this->assertCount(1, $warnings);
        $this->assertCount(1, $info);
    }

    /** @test */
    public function it_groups_findings_by_file()
    {
        $findings = [
            ['file_path' => 'file1.sas', 'rule_code' => 'SAS001'],
            ['file_path' => 'file1.sas', 'rule_code' => 'SAS002'],
            ['file_path' => 'file2.sas', 'rule_code' => 'SAS003'],
        ];

        $grouped = $this->service->groupFindingsByFile($findings);

        $this->assertIsArray($grouped);
        $this->assertArrayHasKey('file1.sas', $grouped);
        $this->assertArrayHasKey('file2.sas', $grouped);
        $this->assertCount(2, $grouped['file1.sas']);
        $this->assertCount(1, $grouped['file2.sas']);
    }
}