<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Data\ExecutedValue;
use App\Services\Reading\ReadingAnswerMatcher;
use PHPUnit\Framework\TestCase;

class ReadingAnswerMatcherTest extends TestCase
{
    private ReadingAnswerMatcher $matcher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->matcher = new ReadingAnswerMatcher;
    }

    public function test_a_traced_value_does_not_accept_null_for_an_integer(): void
    {
        $this->assertFalse($this->matcher->matches('null', $this->tracedValue('9')));
    }

    public function test_a_traced_value_accepts_the_same_value(): void
    {
        $this->assertTrue($this->matcher->matches('9', $this->tracedValue('9')));
    }

    public function test_a_traced_array_accepts_other_spacing_and_quotes(): void
    {
        $this->assertTrue($this->matcher->matches('["a"=>[1,2], "b" => null]', $this->tracedValue("['a' => [1, 2], 'b' => NULL]")));
    }

    public function test_a_traced_string_accepts_the_text_without_quotes(): void
    {
        $this->assertTrue($this->matcher->matches('gold', $this->tracedValue("'gold'")));
    }

    public function test_a_traced_string_rejects_another_text(): void
    {
        $this->assertFalse($this->matcher->matches('silver', $this->tracedValue("'gold'")));
    }

    public function test_it_accepts_the_right_integer(): void
    {
        $this->assertTrue($this->matcher->matches(' 6 ', $this->valueOf(6)));
    }

    public function test_it_rejects_a_wrong_integer(): void
    {
        $this->assertFalse($this->matcher->matches('7', $this->valueOf(6)));
    }

    public function test_it_rejects_an_empty_answer(): void
    {
        $this->assertFalse($this->matcher->matches('', $this->valueOf('')));
    }

    public function test_it_accepts_a_string_without_quotes(): void
    {
        $this->assertTrue($this->matcher->matches('hello world', $this->valueOf('hello world')));
    }

    public function test_it_accepts_a_string_with_single_quotes(): void
    {
        $this->assertTrue($this->matcher->matches("'hello world'", $this->valueOf('hello world')));
    }

    public function test_it_accepts_a_string_with_double_quotes(): void
    {
        $this->assertTrue($this->matcher->matches('"hello world"', $this->valueOf('hello world')));
    }

    public function test_it_rejects_a_different_string(): void
    {
        $this->assertFalse($this->matcher->matches('hello', $this->valueOf('hello world')));
    }

    public function test_it_accepts_a_list_in_short_array_syntax(): void
    {
        $this->assertTrue($this->matcher->matches("[ 'a',  'b' ]", $this->valueOf(['a', 'b'])));
    }

    public function test_it_accepts_a_list_in_json_syntax(): void
    {
        $this->assertTrue($this->matcher->matches('[1,2,3]', $this->valueOf([1, 2, 3])));
    }

    public function test_it_rejects_a_list_in_the_wrong_order(): void
    {
        $this->assertFalse($this->matcher->matches('[3, 2, 1]', $this->valueOf([1, 2, 3])));
    }

    public function test_it_accepts_an_associative_array_in_short_array_syntax(): void
    {
        $this->assertTrue($this->matcher->matches("['total' => 10, 'items' => [1, 2]]", $this->valueOf(['total' => 10, 'items' => [1, 2]])));
    }

    public function test_it_accepts_a_boolean_in_any_case(): void
    {
        $this->assertTrue($this->matcher->matches('TRUE', $this->valueOf(true)));
    }

    public function test_it_accepts_null(): void
    {
        $this->assertTrue($this->matcher->matches('null', $this->valueOf(null)));
    }

    public function test_it_accepts_a_float(): void
    {
        $this->assertTrue($this->matcher->matches('2.5', $this->valueOf(2.5)));
    }

    public function test_it_does_not_accept_a_string_answer_for_a_number_written_in_quotes(): void
    {
        $this->assertFalse($this->matcher->matches("'6'", $this->valueOf(6)));
    }

    private function valueOf(mixed $value): ExecutedValue
    {
        return new ExecutedValue(var_export($value, true), json_encode($value, JSON_THROW_ON_ERROR));
    }

    /**
     * A value from the trace: written as PHP short syntax, with no JSON form.
     */
    private function tracedValue(string $written): ExecutedValue
    {
        return new ExecutedValue($written, '');
    }
}
