<?php
session_start();
session_destroy();
header("Location: /Dry_clean/");
exit();
