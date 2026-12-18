<?php 
    if (!defined('R_PILOT')) { exit(); }
    
        $ads_area = array();
        $ads_area['728x90']     = '';
        $ads_area['300x250']    = '';
        $ads_area['600x300']    = '';
        $ads_area['728x90_main']    = '';
        $ads_area['300x250_main'] = '';
        if (!empty($_POST['ad_728x90'])) {
            $ads_area['728x90'] = $_POST['ad_728x90'];
            $ads_area['728x90'] = str_replace("'", '"', $ads_area['728x90']);
        }
        if (!empty($_POST['ad_300x250'])) {
            $ads_area['300x250'] = $_POST['ad_300x250'];
            $ads_area['300x250'] = str_replace("'", '"', $ads_area['300x250']);
        }
        if (!empty($_POST['ad_600x300'])) {
            $ads_area['600x300'] = $_POST['ad_600x300'];
            $ads_area['600x300'] = str_replace("'", '"', $ads_area['600x300']);
        }
        if (!empty($_POST['ad_728x90_main'])) {
            $ads_area['728x90_main'] = $_POST['ad_728x90_main'];
            $ads_area['728x90_main'] = str_replace("'", '"', $ads_area['728x90_main']);
        }
        if (!empty($_POST['ad_300x250_main'])) {
            $ads_area['300x250_main'] = $_POST['ad_300x250_main'];
            $ads_area['300x250_main'] = str_replace("'", '"', $ads_area['300x250_main']);
        }
        $assignments = ['728x90 = ?', '300x250 = ?', '600x300 = ?', '728x90_main = ?', '300x250_main = ?'];
        $values = array_values($ads_area);
        if (array_key_exists('ads_video', $_POST)) {
            $video = is_string($_POST['ads_video']) ? trim($_POST['ads_video']) : null;
            if ($video === null || ($video !== '' && (!filter_var($video, FILTER_VALIDATE_URL)
                    || strtolower((string)parse_url($video, PHP_URL_SCHEME)) !== 'https'))) {
                $data['status'] = 400;
                $data['error_message'] = 'Enter a valid HTTPS VAST ad tag URL.';
                return;
            }
            $assignments[] = 'ads_video = ?';
            $values[] = $video;
        }
        $statement = $GameMonetizeConnect->prepare("UPDATE " . ADS . " SET " . implode(', ', $assignments));
        $statement->execute($values);

        $data['status'] = 200;
        $data['success_message'] = $lang['ads_saved'];