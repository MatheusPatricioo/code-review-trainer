<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Exceptions\UninstrumentableCodeException;
use PhpParser\Error as ParserError;
use PhpParser\Node;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard as PrettyPrinter;

/**
 * Adds a call to the trace recorder around every statement inside functions, methods and closures,
 * with the line number of the original code, so the run reports each line it went through.
 */
final class CodeInstrumenter
{
    private readonly Parser $parser;

    public function __construct(private readonly PrettyPrinter $prettyPrinter = new PrettyPrinter)
    {
        $this->parser = (new ParserFactory)->createForNewestSupportedVersion();
    }

    /**
     * @param  string  $code  code without the opening tag; its first line is line 1
     */
    public function instrument(string $code): string
    {
        try {
            $statements = (array) $this->parser->parse("<?php\n".$code);
        } catch (ParserError $error) {
            throw UninstrumentableCodeException::becauseItDoesNotParse($error);
        }

        $traverser = new NodeTraverser(new class($this->parser) extends NodeVisitorAbstract
        {
            /** Node types whose "stmts" are lines that run (class bodies are declarations, not lines). */
            private const array RUNNABLE_BLOCKS = [
                Stmt\Function_::class, Stmt\ClassMethod::class, Closure::class,
                Stmt\If_::class, Stmt\ElseIf_::class, Stmt\Else_::class,
                Stmt\For_::class, Stmt\Foreach_::class, Stmt\While_::class, Stmt\Do_::class,
                Stmt\TryCatch::class, Stmt\Catch_::class, Stmt\Finally_::class,
                Stmt\Case_::class, Stmt\Block::class,
            ];

            /** Lines after which the code may not continue on the next statement: recorded before they run. */
            private const array CONTROL_STATEMENTS = [
                Stmt\Return_::class, Stmt\Break_::class, Stmt\Continue_::class,
                Stmt\If_::class, Stmt\For_::class, Stmt\Foreach_::class, Stmt\While_::class, Stmt\Do_::class,
                Stmt\Switch_::class, Stmt\TryCatch::class, Stmt\Goto_::class,
            ];

            /** @var list<string> */
            private array $functionNames = [];

            public function __construct(private readonly Parser $parser) {}

            public function enterNode(Node $node): null
            {
                if ($node instanceof Stmt\Function_ || $node instanceof Stmt\ClassMethod) {
                    $this->functionNames[] = $node->name->toString();
                }

                if ($node instanceof Closure) {
                    $this->functionNames[] = '{closure}';
                }

                return null;
            }

            public function leaveNode(Node $node): null
            {
                if (in_array($node::class, self::RUNNABLE_BLOCKS, true) && is_array($node->stmts ?? null)) {
                    $node->stmts = $this->withRecorderCalls($node->stmts);
                }

                if ($node instanceof Stmt\Function_ || $node instanceof Stmt\ClassMethod || $node instanceof Closure) {
                    array_pop($this->functionNames);
                }

                return null;
            }

            /**
             * @param  array<Stmt>  $statements
             * @return list<Stmt>
             */
            private function withRecorderCalls(array $statements): array
            {
                $instrumented = [];

                foreach ($statements as $statement) {
                    if ($statement instanceof Stmt\Nop || $statement instanceof Stmt\Function_ || $statement instanceof Stmt\ClassLike) {
                        $instrumented[] = $statement;

                        continue;
                    }

                    $recorderCall = $this->recorderCall($statement->getStartLine() - 1);

                    array_push($instrumented, ...($this->isControl($statement)
                        ? [$recorderCall, $statement]
                        : [$statement, $recorderCall]));
                }

                return $instrumented;
            }

            private function isControl(Stmt $statement): bool
            {
                $throwsOrExits = $statement instanceof Stmt\Expression
                    && ($statement->expr instanceof Node\Expr\Throw_ || $statement->expr instanceof Node\Expr\Exit_);

                return $throwsOrExits || in_array($statement::class, self::CONTROL_STATEMENTS, true);
            }

            private function recorderCall(int $line): Stmt
            {
                $function = var_export(end($this->functionNames) ?: '{main}', true);

                /** @var array{0: Stmt} $parsed */
                $parsed = $this->parser->parse("<?php \\__TraceRecorder::step({$line}, {$function}, get_defined_vars());");

                return $parsed[0];
            }
        });

        return $this->prettyPrinter->prettyPrint($traverser->traverse($statements));
    }
}
