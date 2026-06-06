<?php

/*
=====================================================
 Copyright (c) 2022-2024 MrDeath && Timmy
=====================================================
 This code is protected by copyright
=====================================================
*/
  
if( !defined('DATALIFEENGINE' ) ) {
	die('Hacking attempt!');
}

require_once (DLEPlugins::Check(ENGINE_DIR.'/mrdeath/aaparser/functions/kodik_cache.php'));

if ( !isset($kodik_playlist_fullstory) ) {
  
header('Content-Type: text/html; charset=utf-8');

function kodik_api($url) {
	if ( $curl = curl_init()) {
		$headers = array(
        	'User-Agent: Mozilla/5.0 (Windows NT 6.1; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/90.0.2924.87 Safari/537.36',
        	'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        	'Accept-Language: ru-RU,ru;q=0.8,en-US;q=0.5,en;q=0.3',
        	'Connection: keep-alive',
        	'Cache-Control: max-age=0',
        	'Upgrade-Insecure-Requests: 1'
    	);
		curl_setopt($curl, CURLOPT_URL, $url);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
		$out = curl_exec($curl);
		$parse = json_decode($out, true);
		curl_close($curl);
	} else {
		$out = file_get_contents($url);
		$parse = json_decode($out, true);
	}
	return $parse;
}



$news_id = isset($_POST['news_id']) ? intval($_POST['news_id']) : false;
$api_token = $aaparser_config['settings']['kodik_api_key'] ?? false;
$action = $_POST['action'] ?? 'load_player';

$this_season = isset($_POST['this_season']) ? intval($_POST['this_season']) : 0;
$this_episode = isset($_POST['this_episode']) ? intval($_POST['this_episode']) : 0;
$this_translator = isset($_POST['this_translator']) ? intval($_POST['this_translator']) : 0;

if(isset($aaparser_config['player']['sw_setting']) && $aaparser_config['player']['sw_setting']) $sw_player_cookie = "data-player_cookie='1'";
else $sw_player_cookie = "data-player_cookie='0'";

if ( isset($aaparser_config['settings']['kodik_api_domain']) ) $kodik_api_domain = $aaparser_config['settings']['kodik_api_domain'];
else $kodik_api_domain = 'https://kodikapi.com/';
    
if ( isset($aaparser_config['player']['custom_cache']) && $aaparser_config['player']['custom_cache'] == 1 ) $playlist = kodik_cache('playlist_'.$news_id, false, 'player');
else $playlist = dle_cache('kodik_playlist', $news_id, false);

$control_player = '';

if ( $aaparser_config['player']['enable'] != 1 ) die('stop');
elseif ( !$api_token ) die('stop');
elseif ( !$aaparser_config['main_fields']['xf_shikimori_id'] && !$aaparser_config['main_fields']['xf_mdl_id'] && !$aaparser_config['player']['worldart_anime'] && !$aaparser_config['player']['worldart_cinema'] && !$aaparser_config['player']['kinopoisk_id'] && !$aaparser_config['player']['imdb_id'] ) die('stop');
elseif ( $playlist !== false ) $playlist = json_decode($playlist, true);
elseif ( $news_id ) {
    
    $news_row = $db->super_query( "SELECT id, xfields FROM " . PREFIX . "_post WHERE id={$news_id}" );
    if ( !$news_row['id'] ) die('stop');
    
    $post_fields = xfieldsdataload($news_row['xfields']);
    
    if ( $aaparser_config['main_fields']['xf_shikimori_id'] && $post_fields[$aaparser_config['main_fields']['xf_shikimori_id']] ) {
        $translations_hide = $aaparser_config['player']['translations_hide'] ? '&block_translations='.$aaparser_config['player']['translations_hide'] : '';
        $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&shikimori_id='.$post_fields[$aaparser_config['main_fields']['xf_shikimori_id']].'&with_episodes_data=true'.$translations_hide);
    } elseif ( $aaparser_config['main_fields']['xf_mdl_id'] && $post_fields[$aaparser_config['main_fields']['xf_mdl_id']] ) {
        $translations_hide = $aaparser_config['player']['translations_hide_dorama'] ? '&block_translations='.$aaparser_config['player']['translations_hide_dorama'] : '';
        $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&mdl_id='.$post_fields[$aaparser_config['main_fields']['xf_mdl_id']].'&with_episodes_data=true'.$translations_hide);
    } elseif ( $aaparser_config['player']['worldart_anime'] && $post_fields[$aaparser_config['player']['worldart_anime']] ) {
        $translations_hide = $aaparser_config['player']['translations_hide'] ? '&block_translations='.$aaparser_config['player']['translations_hide'] : '';
        if ( stripos($post_fields[$aaparser_config['player']['worldart_anime']], 'world-art.ru') !== false )
            $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&worldart_link='.$post_fields[$aaparser_config['player']['worldart_anime']].'&with_episodes_data=true'.$translations_hide);
        else $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&worldart_animation_id='.$post_fields[$aaparser_config['player']['worldart_anime']].'&with_episodes_data=true'.$translations_hide);
    } elseif ( $aaparser_config['player']['worldart_cinema'] && $post_fields[$aaparser_config['player']['worldart_cinema']] ) {
        $translations_hide = $aaparser_config['player']['translations_hide_dorama'] ? '&block_translations='.$aaparser_config['player']['translations_hide_dorama'] : '';
        if ( stripos($post_fields[$aaparser_config['player']['worldart_cinema']], 'world-art.ru') !== false )
            $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&worldart_link='.$post_fields[$aaparser_config['player']['worldart_cinema']].'&with_episodes_data=true'.$translations_hide);
        else $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&worldart_cinema_id='.$post_fields[$aaparser_config['player']['worldart_cinema']].'&with_episodes_data=true'.$translations_hide);
    } elseif ( $aaparser_config['player']['kinopoisk_id'] && $post_fields[$aaparser_config['player']['kinopoisk_id']] )
        $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&kinopoisk_id='.$post_fields[$aaparser_config['player']['kinopoisk_id']].'&with_episodes_data=true'.$translations_hide);
    elseif ( $aaparser_config['player']['imdb_id'] && $post_fields[$aaparser_config['player']['imdb_id']] )
        $kodik = kodik_api( $kodik_api_domain.'search?token='.$api_token.'&imdb_id='.$post_fields[$aaparser_config['player']['imdb_id']].'&with_episodes_data=true'.$translations_hide);
        
    if ( $kodik['results'] ) {
        $playlist = array();
        $max_episodes = array();
        $max_seasons = array();
        foreach ($kodik['results'] as $num => $translators) {
            $playlist[$num]['translator_name'] = $translators['translation']['title'];
            $playlist[$num]['translator_id'] = $translators['translation']['id'];
            $playlist[$num]['translator_link'] = $translators['link'];
            foreach ( $translators['seasons'] as $season => $episode ) {
				foreach ( $episode['episodes'] as $ep_num => $episode_links ) {
					if ( $episode_links['title'] ) $title = trim(str_replace('серия', '', $episode_links['title']));
					else $title = $ep_num;
					$screenshot = $episode_links['screenshots'][4] ?? null;
					$playlist[$num]['episodes'][$season][$ep_num] = [
						'title' => $title,
						'screenshot' => $screenshot,
					];
					$max_episode = $ep_num;
				}
                $max_season = $season;
            }
            $playlist[$num]['max_season'] = $max_season;
            $playlist[$num]['max_episode'] = $max_episode;
            $max_seasons[] = $max_season;
            $max_episodes[] = $max_episode;
        }
        array_multisort($max_seasons, SORT_DESC, $max_episodes, SORT_DESC, $playlist);
        $playlist[0]['serial_name'] = $kodik['results'][0]['title'];
        if ( $aaparser_config['player']['add_params'] && $post_fields[$aaparser_config['player']['add_params']] ) $playlist[0]['my_params'] = $post_fields[$aaparser_config['player']['add_params']];
        if ( $aaparser_config['player']['geoblock'] && $post_fields[$aaparser_config['player']['geoblock']] ) $playlist[0]['geoblock'] = $post_fields[$aaparser_config['player']['geoblock']];
        if ( isset($aaparser_config['player']['custom_cache']) && $aaparser_config['player']['custom_cache'] == 1 ) kodik_create_cache('playlist_'.$news_id, json_encode($playlist, JSON_UNESCAPED_UNICODE), false, 'player');
        else create_cache('kodik_playlist', json_encode($playlist, JSON_UNESCAPED_UNICODE), $news_id, false);
        unset($translators, $episode, $kodik, $max_episodes, $max_seasons, $max_episode, $max_season);
    }
}

}
elseif ( isset($kodik_playlist_fullstory) && $kodik_playlist_fullstory == 'yes' ) {
    $news_id = $row['id'];
    $action = 'load_player';
    
    if ( isset($aaparser_config['player']['custom_cache']) && $aaparser_config['player']['custom_cache'] == 1 ) $playlist = kodik_cache('playlist_'.$news_id, false, 'player');
    else $playlist = dle_cache('kodik_playlist', $news_id, false);
    if ( $playlist !== false ) $playlist = json_decode($playlist, true);
    else {
        $playlist = [];
        if ( $aaparser_config['player']['preloader'] ) {
            $tpl->set( '{kodik_playlist}', '<div id="kodik_player_ajax" data-news_id="'.$row['id'].'" data-has_cache="no" '.$sw_player_cookie.'><div class="loading-kodik"><div class="arc"></div><div class="arc"></div><div class="arc"></div></div></div>' );
            $tpl->set( '{kodik_control}', '<div class="a" data-player-control>' . $control_player . '</div>' );
        } else {
            $tpl->set( '{kodik_playlist}', '<div id="kodik_player_ajax" data-news_id="'.$row['id'].'" data-has_cache="no" '.$sw_player_cookie.'></div>' );
            $tpl->set( '{kodik_control}', '<div class="b" data-player-control>' . $control_player . '</div>' );
        }
    }
    
}

$serial_name = $playlist[0]['serial_name'];
$add_params = isset($playlist[0]['my_params']) ? '&'.$playlist[0]['my_params'] : '';
$geoblock = isset($playlist[0]['geoblock']) ? '&geoblock='.$playlist[0]['geoblock'] : '';

if ( $is_logged ) {
    if ( $member_id['watched_series'] ) $watched_series = json_decode($member_id['watched_series'], true);
    else $watched_series = [];
        
    foreach ( $watched_series as $key => $value ) {
	   if ( $value['news_id'] == $news_id ) {
            $last_episode = $value['episode'];
            $last_season = $value['season'];
            $last_translator = $value['translation'];
        }
    }
}
elseif ( isset($_COOKIE['watched_series_'.$news_id]) ) {
    $watched_series = explode(',', htmlspecialchars($_COOKIE['watched_series_'.$news_id]));
    $last_translator = $watched_series[0];
    $last_season = $watched_series[1];
    $last_episode = $watched_series[2];
}


if ( $playlist[0]['geoblock'] && $aaparser_config['player']['geoblock_group'] ) {
    $geoblock_group = explode(',', $aaparser_config['player']['geoblock_group']);
    if (in_array($member_id['user_group'], $geoblock_group)) $geoblock = '&geoblock='.$playlist[0]['geoblock'];
    else $geoblock = '';
} else $geoblock = '';

if ($playlist && $action == 'load_player') {
	if ( $aaparser_config['player']['player_posik'] == 1 ) $player_posik = "ibox_right";
	elseif ( $aaparser_config['player']['player_posik'] == 2 ) $player_posik = "ibox_left";
	elseif ( $aaparser_config['player']['player_posik'] == 3 ) $player_posik = "ibox_top";
	else $player_posik = "ibox_bottom";
	$hoverik_used = [];
	$translators = $seasons = '';
    if (isset($aaparser_config['player']['auto_next']) && $aaparser_config['player']['auto_next'] == 1) $autonext = 'yes';
	else $autonext = 'no';
    $ajax_player = '<div id="player" class="b-player" data-autonext="'. $autonext .'">';

    $active_translator = '';

    $episodes = '<div class="prenext"><div id="simple-episodes-tabs" class="simple-episodes-tabs-swilly relative">';
    $season_num = $episode_numb = '';
    $show_seasons = false;
    $show_seasons_attr = ' data-hide_seasons="yes"';
    
    if ($playlist[0]['translator_name']) {
        
        //Проверяем нужно ли показывать кнопки сезонов
        
        foreach ($playlist as $tempnum => $temptranslation) {
            if ( is_array($playlist[$tempnum]['episodes']) && count($playlist[$tempnum]['episodes']) > 1 ) {
                $show_seasons = true;
                $show_seasons_attr = ' data-hide_seasons="no"';
            }
        }
        
        //Кнопки озвучек
        
        $translator_num = 0;
        foreach ($playlist as $num => $translation) {
            if ( isset($last_translator) ) {
                if ( $last_translator == $translation['translator_name'] ) {
                    $active_tr = " active";
                    $translator_num = $num;
                    $active_translator = $translation['translator_name'];
                } else $active_tr = "";
            } else {
                if ( $num == 0 ) {
                    $active_tr = " active";
                    $active_translator = $translation['translator_name'];
                }
                else $active_tr = "";
            }
            if ($aaparser_config['player']['hide_episodes'] == 1 || !$playlist[$num]['episodes'])
                $translators .= '<li onclick="kodik_translates_alt();" class="b-translator__item cursor-pointer flex items-center space-x-4 px-4 py-2 w-full text-sm transition hover:bg-slate-100 dark:hover:bg-zinc-700' . $active_tr . '" data-this_translator="' . $translation['translator_id'] . '" data-this_link="' . $translation['translator_link'] . '?translations=false&hide_selectors=true&only_translations=' . $translation['translator_id'] . $add_params . $geoblock . '">' . $translation['translator_name'] . '</li>';
            else
                $translators .= '<li onclick="kodik_translates();" class="b-translator__item cursor-pointer flex items-center space-x-4 px-4 py-2 w-full text-sm transition hover:bg-slate-100 dark:hover:bg-zinc-700' . $active_tr . '" data-this_translator="' . $translation['translator_id'] . '">' . $translation['translator_name'] . '</li>';


            //Кнопки сезонов
            if ($playlist[$num]['episodes'] !== null) {
				if ( $show_seasons === true && $active_tr ) $seasons .= '<ul data-count="'.count($playlist[$num]['episodes']).'" class="season-tab-'.$translation['translator_id'].' b-simple_seasons__list clearfix">';
				else $seasons .= '<ul data-count="'.count($playlist[$num]['episodes']).'" class="season-tab-'.$translation['translator_id'].' b-simple_seasons__list clearfix" style="display:none">';
            }
        
            foreach ($playlist[$num]['episodes'] as $season => $episode) {
            
                if ( isset($last_season) ) {
                    if ( $last_season == $season && $active_tr ) {
                        $active_szn = " active";
                        $active_season = 'Сезон ' . $season;
                        $season_num = 'not_first';
                    } else $active_szn = "";
                } else {
                    if ( $playlist[$num]['max_season'] == $season && $active_tr ) {
                        $active_szn = " active";
                         $active_season = 'Сезон ' . $season;
                        $season_num = 'not_first';
                    } else $active_szn = "";
                }
                
                if ( $season == 0 ) $seasons .= '<li id="season-'.$playlist[$num]['translator_id'].'-'.$season.'" onclick="kodik_seasons();" class="b-simple_season__item cursor-pointer flex items-center space-x-4 px-4 py-2 w-full text-sm transition hover:bg-slate-100 dark:hover:bg-zinc-700' . $active_szn . '" data-this_season="' . $season . '" data-this_translator="' . $playlist[$num]['translator_id'] . '">Спешлы</li>';
                else $seasons .= '<li id="season-'.$playlist[$num]['translator_id'].'-'.$season.'" onclick="kodik_seasons();" class="b-simple_season__item cursor-pointer flex items-center space-x-4 px-4 py-2 w-full text-sm transition hover:bg-slate-100 dark:hover:bg-zinc-700' . $active_szn . '" data-this_season="' . $season . '" data-this_translator="' . $playlist[$num]['translator_id'] . '">Сезон ' . $season . '</li>';
            
                //Кнопки серий
                
                if ( isset($aaparser_config['player']['vertical_eps']) && $aaparser_config['player']['vertical_eps'] && count($episode) > $aaparser_config['player']['vertical_eps'] ) $sub_class = ' show-flex-grid">';
                else $sub_class = '"><div class="swiper series py-2 swiper-initialized swiper-horizontal swiper-backface-hidden"><div class="swiper-wrapper">';
            
                if ( $active_tr && $active_szn ) $episodes .= '<div id="episodes-tab-'.$translation['translator_id'].'-'.$season.'" class="episode-tab-'.$translation['translator_id'].'-'.$season.' b-simple_episodes__list_swilly relative clearfix'.$sub_class;
                else $episodes .= '<div id="episodes-tab-'.$translation['translator_id'].'-'.$season.'" style="display:none" class="episode-tab-'.$translation['translator_id'].'-'.$season.' b-simple_episodes__list_swilly relative clearfix'.$sub_class;
            
                if ( isset($last_season) ) $season_num = $last_season;
                else $season_num = $playlist[$num]['max_season'];
			
                foreach ($playlist[$num]['episodes'][$season] as $episode_num => $episode_title) {
					if(isset($aaparser_config['player']['sw_setting']) && $aaparser_config['player']['sw_setting']) {
						$takedcookies = $_COOKIE["kodik_newsid_".$news_id."_episode_".$episode_num];
						if ($takedcookies !== null) {
							$sw_cookies = (json_decode($takedcookies, true));
							$sw_time = isset($sw_cookies['time']) && $sw_cookies['time'] > 0 ? floor($sw_cookies['time'] / 60) : 0;
							$sw_duration = isset($sw_cookies['duration']) && $sw_cookies['duration'] > 0 ? floor($sw_cookies['duration'] / 60) . "мин." : 0;
							if (isset($sw_cookies['time']) && isset($sw_cookies['duration']) && $sw_cookies['time'] > 0 && $sw_cookies['duration'] > 0) {
								$progress = round(($sw_cookies['time'] / (int)$sw_cookies['duration']) * 100);
							} else $progress = 0;
							// echo "<br>Episode->(".$episode_num."), Time->(".$sw_time."), Duration->(".$sw_duration."), Progress->(".$progress.")"; // Test echo
						} else unset($sw_time, $sw_duration, $progress);
						if ($progress != 0 && !in_array($episode_num, $hoverik_used)) {
							// $hoverik_used[] = $episode_num;  // Пока нет необходимости
							$progresik = "<progress min='0' max='100' value='".$progress."'>%".$progress."</progress>";
							$hoverik = "<div class='sw_hover'><p>Вы посмотрели</p><p>".$sw_time." из ".$sw_duration."</p></div>";
						} elseif (!in_array($episode_num, $hoverik_used)) {
							// $hoverik_used[] = $episode_num; // Пока нет необходимости
							$progresik = "<progress min='0' max='100' value='0' hidden>%0</progress>";
							$hoverik = "<div class='sw_hover' hidden style='display:none'><p>Вы ещё не смотрели</p></div>";
						}
					}
                    if ( isset($last_episode) ) {
                        if ( $last_episode == $episode_num && $active_tr && $active_szn ) {
                            $active_epzd = " active";
                            $episode_numb = 'not_first';
                        } else $active_epzd = "";
                    } elseif ( $aaparser_config['player']['last_episode'] == 1 ) {
                        if ( $playlist[$translator_num]['max_episode'] == $episode_num && $active_tr && $active_szn ) {
                            $active_epzd = " active";
                            $play_episode = $episode_num;
                            $episode_numb = 'not_first';
                        } else $active_epzd = "";
                    } else {
                        if ( !$play_episode && $active_tr && $active_szn ) {
                            $active_epzd = " active";
                            $play_episode = $episode_num;
                            $episode_numb = 'not_first';
                        } else $active_epzd = "";
                    }
					
					if ($episode_title['screenshot'] !== null && $config['image_lazy'] !== '0') $screnik = '<img data-src="'. $episode_title['screenshot'] .'" alt="'. $episode_title['title'] .'" />';
					elseif ($episode_title['screenshot'] !== null && $config['image_lazy'] === '0') $screnik = '<img src="'. $episode_title['screenshot'] .'" alt="'. $episode_title['title'] .'" />';
					else $screnik = '';

                    if (is_numeric($episode_title['title'])) {
                        $formatted_title = $episode_title['title'];
                    } elseif (preg_match('/^\s*(\d+)\s*-\s*\d+\s*$/', $episode_title['title'], $matches)) {
                        $formatted_title = $matches[1];
                    } else {
                        $formatted_title = "...";
                    }

					// $serik = '<span>Серия ' . $episode_title['title'] . '</span>';
                    // $episodes .= '<div id="episode-'.$season.'-'.$episode_num.'-'.$playlist[$num]['translator_id'].'" onclick="kodik_episodes();" class="b-simple_episode__item_swilly' . $active_epzd . '" data-this_season="' . $season . '" data-this_episode="' . $episode_num . '" data-this_translator="' . $playlist[$num]['translator_id'] . '" data-this_link="'.$translation['translator_link'].'?season='.$season.'&episode='.$episode_num.'&only_translations='.$translation['translator_id'].'&hide_selectors=true'.$add_params.$geoblock.'">'. $serik . $progresik . $hoverik . $screnik .'</div>';
                
                    if (isset($aaparser_config['player']['vertical_eps']) && $aaparser_config['player']['vertical_eps'] && count($episode) > $aaparser_config['player']['vertical_eps']) {
                        $serik = '<div class="size-10 text-sm text-center leading-tight text-slate-400 dark:text-zinc-500 flex items-center justify-center flex-shrink-0 rounded-md transition bg-white dark:bg-zinc-800 dark:hover:bg-zinc-700/50 active:bg-slate-100 dark:active:brightness-110 border border-slate-200 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-700">' . $formatted_title . '</div>';
                        $episodes .= '<div id="episode-'.$season.'-'.$episode_num.'-'.$playlist[$num]['translator_id'].'" onclick="kodik_episodes();" class="b-simple_episode__item_swilly group' . $active_epzd . '" data-this_season="' . $season . '" data-this_episode="' . $episode_num . '" data-this_translator="' . $playlist[$num]['translator_id'] . '" data-this_link="'.$translation['translator_link'].'?season='.$season.'&episode='.$episode_num.'&only_translations='.$translation['translator_id'].'&hide_selectors=true'.$add_params.$geoblock.'"><div class="flex cursor-pointer">' . $serik . '</div></div>';
                    }
                    else {
                        $serik = '<div class="font-medium transition group-[.active]:text-rose-600 group-hover:text-rose-600 flex items-center [&_svg]:hidden group-[.active]:[&_svg]:block [&_svg]:size-5 [&_svg]:mr-1"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"> <path fill="none" d="M0 0h24v24H0z"></path> <path d="M19.376 12.4161L8.77735 19.4818C8.54759 19.635 8.23715 19.5729 8.08397 19.3432C8.02922 19.261 8 19.1645 8 19.0658V4.93433C8 4.65818 8.22386 4.43433 8.5 4.43433C8.59871 4.43433 8.69522 4.46355 8.77735 4.5183L19.376 11.584C19.6057 11.7372 19.6678 12.0477 19.5146 12.2774C19.478 12.3323 19.4309 12.3795 19.376 12.4161Z"></path> </svg> Серия ' . $episode_title['title'] . '</div>';
                        $episodes .= '<div id="episode-'.$season.'-'.$episode_num.'-'.$playlist[$num]['translator_id'].'" onclick="kodik_episodes();" class="b-simple_episode__item_swilly swiper-slide group' . $active_epzd . '" data-this_season="' . $season . '" data-this_episode="' . $episode_num . '" data-this_translator="' . $playlist[$num]['translator_id'] . '" data-this_link="'.$translation['translator_link'].'?season='.$season.'&episode='.$episode_num.'&only_translations='.$translation['translator_id'].'&hide_selectors=true'.$add_params.$geoblock.'"><div class="flex flex-col cursor-pointer"><div class="relative aspect-video rounded-md overflow-hidden [&_img]:w-full [&_img]:h-full [&_img]:object-cover"><div class="hidden group-[.active]:flex absolute w-7 h-4 bg-rose-600 rotate-45 -right-2.5 -top-1"></div>' . $screnik . $progresik . $hoverik . '</div>' . $serik . '</div></div>';
                    }
                }

                $swiper_buttons = '<button type="button" class="lg:hidden series-button-prev z-10 absolute top-6 -left-4 size-9 [&_svg]:size-5 flex items-center justify-center flex-shrink-0 rounded-full transition bg-white hover:shadow-sm dark:bg-zinc-800 dark:hover:brightness-110 active:bg-slate-100 dark:active:brightness-125 border border-slate-200 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-800 disabled:hidden">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill="none" d="M0 0h24v24H0z"></path>
                                    <path d="M10.8284 12.0007L15.7782 16.9504L14.364 18.3646L8 12.0007L14.364 5.63672L15.7782 7.05093L10.8284 12.0007Z"></path>
                                    </svg>
                                </button>
                                <button type="button" class="lg:hidden series-button-next z-10 absolute top-6 -right-4 size-9 [&_svg]:size-5 flex items-center justify-center flex-shrink-0 rounded-full transition bg-white hover:shadow-sm dark:bg-zinc-800 dark:hover:brightness-110 active:bg-slate-100 dark:active:brightness-125 border border-slate-200 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-800 disabled:hidden">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill="none" d="M0 0h24v24H0z"></path>
                                    <path d="M13.1717 12.0007L8.22192 7.05093L9.63614 5.63672L16.0001 12.0007L9.63614 18.3646L8.22192 16.9504L13.1717 12.0007Z"></path>
                                    </svg>
                                </button>';

                if ( isset($aaparser_config['player']['vertical_eps']) && $aaparser_config['player']['vertical_eps'] && count($episode) > $aaparser_config['player']['vertical_eps'] ) {
                    $episodes .= '</div>';
                } else {
                    $episodes .= '</div></div>'.$swiper_buttons.'</div>';
                }
            
            }
        
            $seasons .= '</ul>';
            
        }

        $translators_dropdown = '<div class="col-span-2 lg:col-span-3 sm:col-span-full m-dropdown relative">
                                    <button type="button" aria-expanded="true" aria-haspopup="true" class="m-dropdown-button w-full relative flex items-center flex-shrink-0 rounded-md transition bg-white dark:bg-zinc-800 dark:hover:bg-zinc-700/50 active:bg-slate-100 dark:active:brightness-110 border border-slate-200 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-700 overflow-hidden group disabled:pointer-events-none disabled:opacity-80 disabled:text-slate-400 dark:disabled:text-zinc-500">
                                        <div class="size-10 shrink-0 [&_svg]:size-5 flex items-center justify-center border-r border-slate-200 dark:border-zinc-700/25 transition bg-white group-hover:bg-slate-50 dark:bg-zinc-700/25 dark:group-hover:bg-zinc-700/25">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                            <path fill="none" d="M0 0h24v24H0z"></path>
                                            <path d="M11.9999 13.1714L16.9497 8.22168L18.3639 9.63589L11.9999 15.9999L5.63599 9.63589L7.0502 8.22168L11.9999 13.1714Z"></path>
                                            </svg>
                                        </div>
                                        <span class="truncate px-3 text-sm font-medium leading-none">'. $active_translator .'</span>
                                    </button>
                                    <div role="menu" tabindex="-1" class="sr-only overflow-hidden opacity-0 invisible transition absolute left-0 mt-px w-full rounded-lg bg-white dark:bg-zinc-800 shadow-xl dark:shadow-zinc-900 border border-slate-200 dark:border-zinc-700 z-50">
                                        <div class="py-1" role="none">
                                            <div class="bg-white dark:bg-zinc-800 px-2 py-1">
                                                <input data-dropdown-search type="search" class="w-full border border-slate-200 dark:border-zinc-600 rounded px-2 py-1 outline-none dark:bg-zinc-700" placeholder="Искать">
                                            </div>
                                            <ul id="translators-list" data-dropdown-list class="overflow-auto max-h-52">' . $translators . '</ul>
                                        </div>
                                    </div>
                                </div>';

        $translators = $translators_dropdown;
        
    }
    
    $episodes .= '</div></div>';
    
    if (isset($last_season) && isset($last_translator) && isset($last_episode) && $show_seasons === true) {
        $lastepisodeout = '<div class="b-post__lastepisodeout bg-slate-100 dark:bg-zinc-800"><h2><span class="fa-eye"></span>  ' . $serial_name . '<span id="les">. Вы остановились на ' . $last_season . ' сезоне ' . $last_episode . ' серии в озвучке «' . $last_translator . '»</span><span class="fa-trash" onclick="del(' . $news_id . ');" id="lesc" title="Удалить отметку"></span></h2> </div>';
    } elseif (isset($last_season) && isset($last_translator) && isset($last_episode)) {
        $lastepisodeout = '<div class="b-post__lastepisodeout bg-slate-100 dark:bg-zinc-800"><h2><span class="fa-eye"></span>  ' . $serial_name . '<span id="les">. Вы остановились на ' . $last_episode . ' серии в озвучке «' . $last_translator . '»</span><span class="fa-trash" onclick="del(' . $news_id . ');" id="lesc" title="Удалить отметку"></span></h2> </div>';
    } else
        $lastepisodeout = '';
   
    if ( $aaparser_config['player']['buttons'] == 1 && $playlist[$translator_num]['translator_link'] ) {
        
        if ( $aaparser_config['player']['hide_episodes'] != 1 ) {
            
            if ( $last_season > 0 ) $this_season = "&season=".$last_season;
            else $this_season = "&season=".$playlist[$translator_num]['max_season'];
            if ( $last_episode > 0 ) $this_episode = "&episode=".$last_episode;
            else $this_episode = "&episode=".$play_episode;
            if ( $last_translator > 0 ) $this_translator = "&only_translations=".$last_translator;
            else $this_translator = "&only_translations=".$playlist[$translator_num]['translator_id'];
            
            $iframe_url = $playlist[$translator_num]['translator_link'].'?hide_selectors=true'.$add_params.$geoblock;
        }
        elseif ( $aaparser_config['player']['hide_episodes'] == 1 ) {
            
            $this_season = $last_translator = '';
            if ( $last_translator > 0 ) $this_translator = "&only_translations=".$last_translator;
            else $this_translator = "&only_translations=".$playlist[$translator_num]['translator_id'];
            
            $iframe_url = $playlist[$translator_num]['translator_link'].'?translations=false&hide_selectors=true'.$add_params.$geoblock;
        } else {
            
            if ( $last_season > 0 ) $this_season = "?season=".$last_season.$add_params.$geoblock;
            else $this_season = "?season=".$playlist[$translator_num]['max_season'].$add_params.$geoblock;
            if ( $last_episode > 0 ) $this_episode = "&only_episode=true&episode=".$last_episode;
            else $this_episode = "&only_episode=true&episode=".$playlist[$translator_num]['max_episode'];
            $this_translator = '';
            
            $iframe_url = $playlist[$translator_num]['translator_link'];
        }
        $iframe .= '<div id="ibox" class="'.$player_posik.'"><div id="player-loader-overlay"></div><div id="player_kodik"'.$show_seasons_attr.' style="height: 100%; margin: 0 auto; width: 100%;"><iframe src="'.$iframe_url.$this_season.$this_translator.$this_episode.'" width="724" height="460" frameborder="0" allowfullscreen=""></iframe></div>';
    
        if ($aaparser_config['player']['hide_episodes'] != 1 && $playlist[$num]['episodes']) {
            // $ajax_player = $ajax_player . $seasons . $iframe . $episodes;
            $ajax_player = $ajax_player . $iframe;
        }
		elseif ($aaparser_config['player']['hide_episodes'] != 1 && !$playlist[$num]['episodes'])  {
            // $ajax_player = $ajax_player . $seasons . $iframe;
            $ajax_player = $ajax_player . $iframe;
        }
        else { 
            // $ajax_player =  $ajax_player . $iframe . $episodes;
            $ajax_player =  $ajax_player . $iframe;
        }

        $ajax_player .= '</div></div>';
    
        // $ajax_player = $lastepisodeout . $translators . $ajax_player;
        $ajax_player = $lastepisodeout . $ajax_player;

        

        $seasons_dropdown = '<div class="col-span-2 lg:col-span-3 sm:col-span-full m-dropdown relative">
                                    <button '.($show_seasons ? '' : 'disabled').' type="button" aria-expanded="true" aria-haspopup="true" class="m-dropdown-button w-full relative flex items-center flex-shrink-0 rounded-md transition bg-white dark:bg-zinc-800 dark:hover:bg-zinc-700/50 active:bg-slate-100 dark:active:brightness-110 border border-slate-200 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-700 overflow-hidden group disabled:pointer-events-none disabled:opacity-80 disabled:text-slate-400 dark:disabled:text-zinc-500">
                                        <div class="size-10 shrink-0 [&_svg]:size-5 flex items-center justify-center border-r border-slate-200 dark:border-zinc-700/25 transition bg-white group-hover:bg-slate-50 dark:bg-zinc-700/25 dark:group-hover:bg-zinc-700/25">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                            <path fill="none" d="M0 0h24v24H0z"></path>
                                            <path d="M11.9999 13.1714L16.9497 8.22168L18.3639 9.63589L11.9999 15.9999L5.63599 9.63589L7.0502 8.22168L11.9999 13.1714Z"></path>
                                            </svg>
                                        </div>
                                        <span class="truncate px-3 text-sm font-medium leading-none">'. ($active_season ?? 'Сезон 1') .'</span>
                                    </button>
                                    <div role="menu" tabindex="-1" class="sr-only overflow-hidden opacity-0 invisible transition absolute left-0 mt-px w-full rounded-lg bg-white dark:bg-zinc-800 shadow-xl dark:shadow-zinc-900 border border-slate-200 dark:border-zinc-700 z-50">
                                        <div class="py-1" role="none">
                                            '. $seasons .'
                                        </div>
                                    </div>
                                </div>';

        $episodes_watched = '<div class="col-span-2 lg:col-span-full flex items-center">
                                <button type="button" class="h-10 pl-2.5 pr-2 [&_svg]:size-5 flex items-center justify-center flex-shrink-0 rounded-l-md transition bg-white hover:shadow-sm dark:bg-zinc-800 dark:hover:brightness-110 active:bg-slate-100 dark:active:brightness-125 border border-slate-200 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-800 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                        <path fill="none" d="M0 0h24v24H0z"></path>
                                        <path d="M5 11V13H19V11H5Z"></path>
                                    </svg>
                                </button>

                                <div class="w-full h-10 px-3 bg-white dark:bg-zinc-800 border-y border-slate-200 dark:border-zinc-800 dark:border-x dark:border-x-zinc-900 flex items-center justify-center text-sm font-medium whitespace-nowrap">Просмотрено серий: <span>0</span></div>

                                <button type="button" class="h-10 pr-2.5 pl-2 [&_svg]:size-5 flex items-center justify-center flex-shrink-0 rounded-r-md transition bg-white hover:shadow-sm dark:bg-zinc-800 dark:hover:brightness-110 active:bg-slate-100 dark:active:brightness-125 border border-slate-200 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-800 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                        <path fill="none" d="M0 0h24v24H0z"></path>
                                        <path d="M11 11V5H13V11H19V13H13V19H11V13H5V11H11Z"></path>
                                    </svg>
                                </button>
                            </div>';

        $control_player = $control_player . 
                            '<div class="grid grid-cols-6 gap-4 my-4">' . 
                                $translators . 
                                $seasons_dropdown . 
                                $episodes_watched . 
                            '</div><hr class="border-slate-200 dark:border-zinc-800 mb-4">' . 
                            $episodes;
    
    } else {
        
        if ( $playlist[$translator_num]['translator_link'] ) $iframe_url = $playlist[$translator_num]['translator_link'];
        else $iframe_url = $playlist[$translator_num]['translator_link'];
        $iframe .= '<div id="ibox" class="'.$player_posik.'"><div id="player-loader-overlay"></div><div id="player_kodik"'.$show_seasons_attr.' style="height: 100%; margin: 0 auto; width: 100%;"><iframe src="'.$iframe_url.'" width="724" height="460" frameborder="0" allowfullscreen=""></iframe></div>';
        
        $ajax_player = $ajax_player . $iframe;
        $ajax_player .= '</div></div>';
        $ajax_player = $lastepisodeout . $ajax_player;

    }

    if ( isset($kodik_playlist_fullstory) && $kodik_playlist_fullstory == 'yes' ) {
        $tpl->set( '{kodik_playlist}', '<div id="kodik_player_ajax" data-news_id="'.$row['id'].'" data-has_cache="yes" '.$sw_player_cookie.'>'.$ajax_player.'</div>' );
        $tpl->set( '{kodik_control}', '<div class="c" data-player-control>' . $control_player . '</div>' );
    } else {
        echo $ajax_player . "\n<!--SPLIT-->\n" . $control_player;
    };
	
    
} elseif ( isset($kodik_playlist_fullstory) && $kodik_playlist_fullstory == 'yes' ) {
    if ( $aaparser_config['player']['preloader'] ) {
        $tpl->set( '{kodik_playlist}', '<div id="kodik_player_ajax" data-news_id="'.$row['id'].'" data-has_cache="no" '.$sw_player_cookie.'><div class="loading-kodik"><div class="arc"></div><div class="arc"></div><div class="arc"></div></div></div>' );
        $tpl->set( '{kodik_control}', '<div class="d" data-player-control>' . $control_player . '</div>' );
    } else {
        $tpl->set( '{kodik_playlist}', '<div id="kodik_player_ajax" data-news_id="'.$row['id'].'" data-has_cache="no" '.$sw_player_cookie.'></div>' );
        $tpl->set( '{kodik_control}', '<div class="e" data-player-control>' . $control_player . '</div>' );
    }
}


	// echo "<br><pre>";
	// print_r ($playlist);
	// echo "</pre><br>";