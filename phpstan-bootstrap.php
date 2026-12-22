<?php

// PHPStan checks that views exist, but does not start this package: tell it where the views are.
app('view')->addNamespace('siteinel-ui', __DIR__.'/resources/views');
