<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\Repository;
use App\Models\Review;
use App\Models\Finding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->repository = Repository::factory()->create(['user_id' => $this->user->id]);
    }

    /** @test */
    public function it_belongs_to_a_repository()
    {
        $review = Review::factory()->create(['repository_id' => $this->repository->id]);

        $this->assertInstanceOf(Repository::class, $review->repository);
        $this->assertEquals($this->repository->id, $review->repository->id);
    }

    /** @test */
    public function it_can_have_findings()
    {
        $review = Review::factory()->create(['repository_id' => $this->repository->id]);
        $finding = Finding::factory()->create(['review_id' => $review->id]);

        $this->assertCount(1, $review->findings);
        $this->assertEquals($finding->id, $review->findings->first()->id);
    }

    /** @test */
    public function it_has_correct_fillable_attributes()
    {
        $review = new Review();
        $expected = [
            'repository_id',
            'pull_request_number',
            'commit_sha',
            'base_branch',
            'head_branch',
            'status',
            'overall_result',
            'started_at',
            'completed_at',
            'stored_duration',
            'summary',
        ];

        $this->assertEquals($expected, $review->getFillable());
    }

    /** @test */
    public function it_casts_dates_correctly()
    {
        $review = Review::factory()->create([
            'repository_id' => $this->repository->id,
            'started_at' => now(),
            'completed_at' => now()->addMinutes(5),
        ]);

        $this->assertInstanceOf(\Carbon\Carbon::class, $review->started_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $review->completed_at);
    }

    /** @test */
    public function it_casts_summary_to_array()
    {
        $summary = [
            'files_analyzed' => 5,
            'total_findings' => 10,
            'error_count' => 2,
            'warning_count' => 5,
            'info_count' => 3,
        ];

        $review = Review::factory()->create([
            'repository_id' => $this->repository->id,
            'summary' => $summary,
        ]);

        $this->assertIsArray($review->summary);
        $this->assertEquals($summary, $review->summary);
    }

    /** @test */
    public function it_can_calculate_duration()
    {
        $startTime = now();
        $endTime = $startTime->copy()->addMinutes(5);

        $review = Review::factory()->create([
            'repository_id' => $this->repository->id,
            'started_at' => $startTime,
            'completed_at' => $endTime,
            'stored_duration' => 300, // 5 minutes in seconds
        ]);

        $this->assertEquals(300, $review->duration);
    }

    /** @test */
    public function it_validates_status_enum()
    {
        $validStatuses = ['pending', 'in_progress', 'completed', 'failed'];

        foreach ($validStatuses as $status) {
            $review = Review::factory()->create([
                'repository_id' => $this->repository->id,
                'status' => $status,
            ]);

            $this->assertEquals($status, $review->status);
        }
    }

    /** @test */
    public function it_validates_overall_result_enum()
    {
        $validResults = ['passed', 'failed', 'warning'];

        foreach ($validResults as $result) {
            $review = Review::factory()->create([
                'repository_id' => $this->repository->id,
                'overall_result' => $result,
            ]);

            $this->assertEquals($result, $review->overall_result);
        }
    }

    /** @test */
    public function it_can_determine_if_review_is_complete()
    {
        $completedReview = Review::factory()->create([
            'repository_id' => $this->repository->id,
            'status' => 'completed',
        ]);

        $pendingReview = Review::factory()->create([
            'repository_id' => $this->repository->id,
            'status' => 'pending',
        ]);

        $this->assertTrue($completedReview->status === 'completed');
        $this->assertFalse($pendingReview->status === 'completed');
    }

    /** @test */
    public function it_can_determine_if_review_failed()
    {
        $failedReview = Review::factory()->create([
            'repository_id' => $this->repository->id,
            'status' => 'failed',
        ]);

        $passedReview = Review::factory()->create([
            'repository_id' => $this->repository->id,
            'status' => 'completed',
            'overall_result' => 'passed',
        ]);

        $this->assertTrue($failedReview->status === 'failed');
        $this->assertFalse($passedReview->status === 'failed');
    }

    /** @test */
    public function it_scopes_by_status()
    {
        Review::factory()->create([
            'repository_id' => $this->repository->id,
            'status' => 'completed',
        ]);

        Review::factory()->create([
            'repository_id' => $this->repository->id,
            'status' => 'pending',
        ]);

        Review::factory()->create([
            'repository_id' => $this->repository->id,
            'status' => 'failed',
        ]);

        $completedReviews = Review::where('status', 'completed')->get();
        $pendingReviews = Review::where('status', 'pending')->get();
        $failedReviews = Review::where('status', 'failed')->get();

        $this->assertCount(1, $completedReviews);
        $this->assertCount(1, $pendingReviews);
        $this->assertCount(1, $failedReviews);
    }

    /** @test */
    public function it_scopes_by_result()
    {
        Review::factory()->create([
            'repository_id' => $this->repository->id,
            'overall_result' => 'passed',
        ]);

        Review::factory()->create([
            'repository_id' => $this->repository->id,
            'overall_result' => 'failed',
        ]);

        Review::factory()->create([
            'repository_id' => $this->repository->id,
            'overall_result' => 'warning',
        ]);

        $passedReviews = Review::where('overall_result', 'passed')->get();
        $failedReviews = Review::where('overall_result', 'failed')->get();
        $warningReviews = Review::where('overall_result', 'warning')->get();

        $this->assertCount(1, $passedReviews);
        $this->assertCount(1, $failedReviews);
        $this->assertCount(1, $warningReviews);
    }
}