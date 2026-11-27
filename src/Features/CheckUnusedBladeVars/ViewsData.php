<?php

namespace Imanghafoori\LaravelMicroscope\Features\CheckUnusedBladeVars;

use Imanghafoori\LaravelMicroscope\Foundations\Loop;
use Imanghafoori\TokenAnalyzer\TokenManager;

class ViewsData
{
    public $all = [];

    public $main;

    /**
     * @param  \Illuminate\View\View  $view
     * @return void
     */
    public function add($view)
    {
        $this->main ?: ($this->main = $view);
        $this->all[$view->getName()] = $view;
    }

    public function getMainVars()
    {
        return Loop::mapKey(
            $this->main->getData(),
            static fn ($val, $i) => ['$'.$i => null]
        );
    }

    public function readTokenizedVars()
    {
        $allVars = [];
        foreach ($this->all as $view) {
            $vars = [];
            $tokens = $this->tokenize($view);
            foreach ($tokens as $i => $token) {
                // we collect only vars which are not being declared.
                if (
                    $token[0] == T_VARIABLE
                    &&
                    TokenManager::getNextToken($tokens, $i)[0] !== '='
                ) {
                    $vars[$token[1]] = null;
                }
            }
            $allVars += $vars;
        }

        return $allVars;
    }

    public static function getBladeTokens($path)
    {
        return token_get_all(app('microscope.blade.compiler')->compileString(file_get_contents($path)));
    }

    private function tokenize($view)
    {
        return token_get_all(app('blade.compiler')->compileString(file_get_contents($view->getPath())));
    }
}
