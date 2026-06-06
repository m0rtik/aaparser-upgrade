<?php

if( !defined('DATALIFEENGINE') ) {
	header( "HTTP/1.1 403 Forbidden" );
	header ( 'Location: ../../' );
	die( "Hacking attempt!" );
}

if ( $member_id['watched_series'] ) $watched_series = json_decode($member_id['watched_series'], true);
else $watched_series = [];

$watched_episode = $watched_season = 0;
$watched_translator = '';

if(isset($aaparser_config['player']['sw_setting']) && $aaparser_config['player']['sw_setting']) $sw_player_cookie = "data-player_cookie='1'";
else $sw_player_cookie = "data-player_cookie='0'";

foreach ( $watched_series as $key => $value ) {
	if ( $value['news_id'] == $row['id'] ) {
      	$watched_episode = $value['episode'];
      	$watched_season = $value['season'];
      	$watched_translator = $value['translation'];
    }
}

if ( $watched_episode && $watched_season && $watched_translator ) {
  	$tpl->set('[watched_series]', "");
  	$tpl->set('[/watched_series]', "");
	$tpl->set('{watched_episode}', $watched_episode);
	$tpl->set('{watched_season}', $watched_season);
	$tpl->set('{watched_translator}', $watched_translator);
}
else {
  	$tpl->set_block("'\\[watched_series\\](.*?)\\[/watched_series\\]'si", '');
	$tpl->set('{watched_episode}', "");
	$tpl->set('{watched_season}', "");
	$tpl->set('{watched_translator}', "");
}

if ( $aaparser_config['push_notifications']['enable'] && $is_logged ) {
	if ( $member_id['push_subscribe'] ) $push_subscribe = json_decode($member_id['push_subscribe'], true);
	else $push_subscribe = [];
	
	if ( in_array($row['id'], $push_subscribe) ) {
  		$push_subscribe_block = '<div class="js-toggle-fav btn"><span id="push_subscribe" onclick="PushSubscribe(\''.$row['id'].'\', \'subscribe\');return false;" style="display:none;"><i class="'.$aaparser_config['push_notifications']['fa_icons'].' fa-bell"></i> Отслеживать</span><span id="push_unsubscribe" class="is-active" onclick="PushSubscribe(\''.$row['id'].'\', \'unsubscribe\');return false;"><i class="'.$aaparser_config['push_notifications']['fa_icons'].' fa-bell-slash"></i> Отписаться</span></div>';
      	$user_subscribed = '<div class="poster_subscribes"><div class="poster_subscribes-item" title="Вы подписаны"><span class="'.$aaparser_config['push_notifications']['fa_icons'].' fa-bell"></span></div></div>';
	} else {
  		$push_subscribe_block = '<div class="js-toggle-fav btn"><span id="push_subscribe" onclick="PushSubscribe(\''.$row['id'].'\', \'subscribe\');return false;"><i class="'.$aaparser_config['push_notifications']['fa_icons'].' fa-bell"></i> Отслеживать</span><span id="push_unsubscribe" class="is-active" onclick="PushSubscribe(\''.$row['id'].'\', \'unsubscribe\');return false;" style="display:none;"><i class="'.$aaparser_config['push_notifications']['fa_icons'].' fa-bell-slash"></i> Отписаться</span></div>';
      	$user_subscribed = '';
	}
  
	$is_viewed = $db->super_query("select count(*) as count FROM ".PREFIX."_subscribe_info where user_id={$member_id['user_id']} and post_id=".$row['id']);
  	if ($is_viewed['count'] > 0) {
     	$db->query("DELETE FROM ".PREFIX."_subscribe_info WHERE user_id='{$member_id['user_id']}' AND post_id='{$row['id']}'");
    }
  	$tpl->set( '[push_subscribe]', "" );
  	$tpl->set( '[/push_subscribe]', "" );
	$tpl->set( '{push_subscribe}', $push_subscribe_block );
	$tpl->set( '{user_subscribed}', $user_subscribed );
} else {
  	$tpl->set_block("'\\[push_subscribe\\](.*?)\\[/push_subscribe\\]'si", '');
  	$tpl->set( '{push_subscribe}', "" );
  	$tpl->set( '{user_subscribed}', "" );
}

if ( isset($aaparser_config['player']['player_method']) && $aaparser_config['player']['player_method'] == 1 ) {
    $kodik_playlist_fullstory = 'yes';
    if ( $aaparser_config['player']['method'] == 1 ) include (DLEPlugins::Check(ENGINE_DIR.'/mrdeath/aaparser/ajax/playlist_new.php'));
    elseif ( $aaparser_config['player']['method'] == 2 ) include (DLEPlugins::Check(ENGINE_DIR.'/mrdeath/aaparser/ajax/playlist_screen.php'));
    else include (DLEPlugins::Check(ENGINE_DIR.'/mrdeath/aaparser/ajax/playlist.php'));
} else {
    if ( $aaparser_config['player']['preloader'] ) $tpl->set( '{kodik_playlist}', '<div id="kodik_player_ajax" data-news_id="'.$row['id'].'" data-has_cache="no" '.$sw_player_cookie.'><div class="loading-kodik"><div class="arc"></div><div class="arc"></div><div class="arc"></div></div></div>' );
    else $tpl->set( '{kodik_playlist}', '<div id="kodik_player_ajax" data-news_id="'.$row['id'].'" data-has_cache="no" '.$sw_player_cookie.'></div>' );
}

if ( isset($aaparser_config['persons']['personas_on']) && $aaparser_config['persons']['personas_on'] == 1 && isset($aaparser_config['main_fields']['xf_shikimori_id']) && isset($xfieldsdata[$aaparser_config['main_fields']['xf_shikimori_id']]) && $xfieldsdata[$aaparser_config['main_fields']['xf_shikimori_id']] ) {
    if ( $aaparser_config['persons']['main_characters'] == 1 ) $tpl->set( '{kodik_main_characters}', '<div id="main_characters_block" data-sh_id="'.strip_tags($xfieldsdata[$aaparser_config['main_fields']['xf_shikimori_id']]).'">Загрузка...</div>' );
    else $tpl->set( '{kodik_main_characters}', '' );
    if ( $aaparser_config['persons']['characters'] == 1 ) $tpl->set( '{kodik_sub_characters}', '<div id="sub_characters_block" data-sh_id="'.strip_tags($xfieldsdata[$aaparser_config['main_fields']['xf_shikimori_id']]).'">Загрузка...</div>' );
    else $tpl->set( '{kodik_sub_characters}', '' );
    if ( $aaparser_config['persons']['persons'] == 1 ) $tpl->set( '{kodik_persons}', '<div id="persons_block" data-sh_id="'.strip_tags($xfieldsdata[$aaparser_config['main_fields']['xf_shikimori_id']]).'">Загрузка...</div>' );
    else $tpl->set( '{kodik_persons}', '' );
} else {
    $tpl->set( '{kodik_main_characters}', '' );
    $tpl->set( '{kodik_sub_characters}', '' );
    $tpl->set( '{kodik_persons}', '' );
}
if (isset($aaparser_config['player']['voicerate_mod']) && $aaparser_config['player']['voicerate_mod'] == 1) {
    $tpl->set( '{kodik_voicerate}', '<div id="voicerate_mod" data-news_id="'.$row['id'].'">Загрузка...</div>' );
} else $tpl->set( '{kodik_voicerate}', '' );

if ( isset($aaparser_config['persons']['personas_on_dorama']) && $aaparser_config['persons']['personas_on_dorama'] == 1 && isset($aaparser_config['main_fields']['xf_mdl_id']) && isset($xfieldsdata[$aaparser_config['main_fields']['xf_mdl_id']]) && $xfieldsdata[$aaparser_config['main_fields']['xf_mdl_id']] ) {
    $kodik_persons_dorama = 'yes';
    include (DLEPlugins::Check(ENGINE_DIR.'/mrdeath/aaparser/ajax/persons.php'));
} else $tpl->set( '{kodik_persons_dorama}', '' );

if ( $aaparser_config['calendar_settings']['enable_schedule'] && $aaparser_config['calendar_settings']['schedule_main'] ) {
	$raspisanie_ongoingov = dle_cache( "raspisanie_ongoingov", false );
	if( $raspisanie_ongoingov === false ) {
		$raspisanie_ongoingov = [];
		$sql_select = "SELECT * FROM " . PREFIX . "_raspisanie_ongoingov ORDER BY date ASC";
		$sql_result = $db->query( $sql_select );
		while ( $schedule_row = $db->get_row( $sql_result ) ) {
			$raspisanie_ongoingov[] = $schedule_row;
		}
  		$db->free( $sql_result );
		if ( $raspisanie_ongoingov ) {
			create_cache( "raspisanie_ongoingov", json_encode($raspisanie_ongoingov, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), false );
		}
	} else $raspisanie_ongoingov = json_decode($raspisanie_ongoingov, true);

	if ( $member_id['favorites'] ) $my_list = explode(',', $member_id['favorites']);
	else $my_list = [];

	$calendar_mas = [];
	$anime_list_today = $anime_list_tomorrow = '';

	foreach ( $raspisanie_ongoingov as $rnum => $raspisanie ) {
  		if ( $rnum > 1 ) continue;
  		$position = 1;
  		$anime_list_mas = json_decode($raspisanie['anime_list'], true);
  		foreach ( $anime_list_mas as $anime_item ) {
      		if ( $anime_item['image'] ) {
          		$temp_poster = explode('|', $anime_item['image']);
          		if ( strpos($temp_poster[0], '/uploads/posts/') == false ) $poster = '/uploads/posts/'.$temp_poster[0];
          		else $poster = $temp_poster[0];
        	} else $poster = '';
      		if ( in_array($anime_item['news_id'], $my_list) ) $add_to_list = '<div id="watchlist-on-'.$anime_item['news_id'].'" style="display:none;" onclick="FastList(\''.$anime_item['news_id'].'\', \'plus\'); return false;" class="cursor-pointer ml-auto size-10 flex items-center justify-center flex-shrink-0 rounded-full transition bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 active:bg-slate-300 dark:active:bg-zinc-600 border border-slate-100 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-700">
            	<svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24" fill="none">
                	<path d="M8.96173 18.9109L9.42605 18.3219L8.96173 18.9109ZM12 5.50063L11.4596 6.02073C11.601 6.16763 11.7961 6.25063 12 6.25063C12.2039 6.25063 12.399 6.16763 12.5404 6.02073L12 5.50063ZM15.0383 18.9109L15.5026 19.4999L15.0383 18.9109ZM9.42605 18.3219C7.91039 17.1271 6.25307 15.9603 4.93829 14.4798C3.64922 13.0282 2.75 11.3345 2.75 9.1371H1.25C1.25 11.8026 2.3605 13.8361 3.81672 15.4758C5.24723 17.0866 7.07077 18.3752 8.49742 19.4999L9.42605 18.3219ZM2.75 9.1371C2.75 6.98623 3.96537 5.18252 5.62436 4.42419C7.23607 3.68748 9.40166 3.88258 11.4596 6.02073L12.5404 4.98053C10.0985 2.44352 7.26409 2.02539 5.00076 3.05996C2.78471 4.07292 1.25 6.42503 1.25 9.1371H2.75ZM8.49742 19.4999C9.00965 19.9037 9.55954 20.3343 10.1168 20.6599C10.6739 20.9854 11.3096 21.25 12 21.25V19.75C11.6904 19.75 11.3261 19.6293 10.8736 19.3648C10.4213 19.1005 9.95208 18.7366 9.42605 18.3219L8.49742 19.4999ZM15.5026 19.4999C16.9292 18.3752 18.7528 17.0866 20.1833 15.4758C21.6395 13.8361 22.75 11.8026 22.75 9.1371H21.25C21.25 11.3345 20.3508 13.0282 19.0617 14.4798C17.7469 15.9603 16.0896 17.1271 14.574 18.3219L15.5026 19.4999ZM22.75 9.1371C22.75 6.42503 21.2153 4.07292 18.9992 3.05996C16.7359 2.02539 13.9015 2.44352 11.4596 4.98053L12.5404 6.02073C14.5983 3.88258 16.7639 3.68748 18.3756 4.42419C20.0346 5.18252 21.25 6.98623 21.25 9.1371H22.75ZM14.574 18.3219C14.0479 18.7366 13.5787 19.1005 13.1264 19.3648C12.6739 19.6293 12.3096 19.75 12 19.75V21.25C12.6904 21.25 13.3261 20.9854 13.8832 20.6599C14.4405 20.3343 14.9903 19.9037 15.5026 19.4999L14.574 18.3219Z" fill="currentColor"/>
                </svg>
         		</div><div id="watchlist-off-'.$anime_item['news_id'].'" onclick="FastList(\''.$anime_item['news_id'].'\', \'minus\'); return false;" class="cursor-pointer ml-auto size-10 flex items-center justify-center flex-shrink-0 rounded-full transition bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 active:bg-slate-300 dark:active:bg-zinc-600 border border-slate-100 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-700 watchlist_btn_success">
            	<svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24" fill="none">
                    <path d="M2 9.1371C2 14 6.01943 16.5914 8.96173 18.9109C10 19.7294 11 20.5 12 20.5C13 20.5 14 19.7294 15.0383 18.9109C17.9806 16.5914 22 14 22 9.1371C22 4.27416 16.4998 0.825464 12 5.50063C7.50016 0.825464 2 4.27416 2 9.1371Z" fill="currentColor"/>
                </svg>
         		</div>';
     		else $add_to_list = '<div id="watchlist-on-'.$anime_item['news_id'].'" onclick="FastList(\''.$anime_item['news_id'].'\', \'plus\'); return false;" class="cursor-pointer ml-auto size-10 flex items-center justify-center flex-shrink-0 rounded-full transition bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 active:bg-slate-300 dark:active:bg-zinc-600 border border-slate-100 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-700">
            	<svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24" fill="none">
                	<path d="M8.96173 18.9109L9.42605 18.3219L8.96173 18.9109ZM12 5.50063L11.4596 6.02073C11.601 6.16763 11.7961 6.25063 12 6.25063C12.2039 6.25063 12.399 6.16763 12.5404 6.02073L12 5.50063ZM15.0383 18.9109L15.5026 19.4999L15.0383 18.9109ZM9.42605 18.3219C7.91039 17.1271 6.25307 15.9603 4.93829 14.4798C3.64922 13.0282 2.75 11.3345 2.75 9.1371H1.25C1.25 11.8026 2.3605 13.8361 3.81672 15.4758C5.24723 17.0866 7.07077 18.3752 8.49742 19.4999L9.42605 18.3219ZM2.75 9.1371C2.75 6.98623 3.96537 5.18252 5.62436 4.42419C7.23607 3.68748 9.40166 3.88258 11.4596 6.02073L12.5404 4.98053C10.0985 2.44352 7.26409 2.02539 5.00076 3.05996C2.78471 4.07292 1.25 6.42503 1.25 9.1371H2.75ZM8.49742 19.4999C9.00965 19.9037 9.55954 20.3343 10.1168 20.6599C10.6739 20.9854 11.3096 21.25 12 21.25V19.75C11.6904 19.75 11.3261 19.6293 10.8736 19.3648C10.4213 19.1005 9.95208 18.7366 9.42605 18.3219L8.49742 19.4999ZM15.5026 19.4999C16.9292 18.3752 18.7528 17.0866 20.1833 15.4758C21.6395 13.8361 22.75 11.8026 22.75 9.1371H21.25C21.25 11.3345 20.3508 13.0282 19.0617 14.4798C17.7469 15.9603 16.0896 17.1271 14.574 18.3219L15.5026 19.4999ZM22.75 9.1371C22.75 6.42503 21.2153 4.07292 18.9992 3.05996C16.7359 2.02539 13.9015 2.44352 11.4596 4.98053L12.5404 6.02073C14.5983 3.88258 16.7639 3.68748 18.3756 4.42419C20.0346 5.18252 21.25 6.98623 21.25 9.1371H22.75ZM14.574 18.3219C14.0479 18.7366 13.5787 19.1005 13.1264 19.3648C12.6739 19.6293 12.3096 19.75 12 19.75V21.25C12.6904 21.25 13.3261 20.9854 13.8832 20.6599C14.4405 20.3343 14.9903 19.9037 15.5026 19.4999L14.574 18.3219Z" fill="currentColor"/>
                </svg>
         		</div><div id="watchlist-off-'.$anime_item['news_id'].'" style="display:none;" onclick="FastList(\''.$anime_item['news_id'].'\', \'minus\'); return false;" class="cursor-pointer ml-auto size-10 flex items-center justify-center flex-shrink-0 rounded-full transition bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 active:bg-slate-300 dark:active:bg-zinc-600 border border-slate-100 dark:border-zinc-800 focus:border-slate-300 dark:focus:border-zinc-700 watchlist_btn_success">
            	<svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24" fill="none">
                    <path d="M2 9.1371C2 14 6.01943 16.5914 8.96173 18.9109C10 19.7294 11 20.5 12 20.5C13 20.5 14 19.7294 15.0383 18.9109C17.9806 16.5914 22 14 22 9.1371C22 4.27416 16.4998 0.825464 12 5.50063C7.50016 0.825464 2 4.27416 2 9.1371Z" fill="currentColor"/>
                </svg>
         		</div>';
      		if ( ($position+1) > 6 ) $tdhid = ' style="display:none"';
        	else $tdhid = '';
      		if ( $rnum == 0 ) $anime_list_today .= '<li'.$tdhid.'>
				<article class="flex items-center">
					<a href="'.$anime_item['full_link'].'" class="mr-3 flex-shrink-0 aspect-[5/7] w-12 rounded overflow-hidden [&amp;_img]:w-full [&amp;_img]:h-full [&amp;_img]:object-cover">
						<img src="'.$poster.'" alt="Постер '.$anime_item['russian'].'">
					</a>
					<div class="space-y-2 flex flex-col overflow-hidden">
						<a title="'.$anime_item['russian'].'" href="'.$anime_item['full_link'].'" class="truncate transition hover:text-rose-600">'.$anime_item['russian'].'</a>
						<div class="text-sm text-slate-400 dark:text-zinc-500">Ожидается: '.$anime_item['next_episode'].' серия</div>
					</div>
				</article>
			</li>';

      		$position++;
    	}
  		$anime_list .= '</div>';
    }

	$tpl->set ( '{today-ongoings}', $anime_list_today );
	$tpl->set ( '{tomorrow-ongoings}', $anime_list_tomorrow );
}
else {
  	$tpl->set ( '{today-ongoings}', '' );
	$tpl->set ( '{tomorrow-ongoings}', '' );
}