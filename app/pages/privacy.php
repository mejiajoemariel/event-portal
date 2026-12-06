<?php
// Public page: no login needed, so students can read it before signing in.
render('privacy', ['org' => setting('org_name', 'the organization')], 'Privacy notice');
