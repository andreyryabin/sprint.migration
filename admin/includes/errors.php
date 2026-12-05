<?php

if (isset($exception)) {
    echo '<div class="sp-col">' . htmlspecialcharsbx($exception->getMessage()) . '</div>';
}
