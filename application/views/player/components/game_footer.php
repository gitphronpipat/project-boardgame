<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Shared Footer Partial (application/views/player/components/game_footer.php)
 * โหลด Hybrid Firebase Realtime และ Global Player Widget (Presence, Invites, Chat, Edit Profile Modal)
 */
$this->load->view('player/components/firebase_realtime');
$this->load->view('player/global_widget');
