<?php
/**
 * Behavior checks inside a test WordPress: wp eval-file tests/wp-checks.php
 * Needs an API key in the settings and uses about 30 API requests. Changes the cache index, so never run it on a live site.
 */
if (!defined('WP_CLI')) {
    exit;
}
$fail=0; function ok($n,$c,$x=null){global $fail; echo ($c?'ok   ':'FAIL ').$n.($c?'':' '.wp_json_encode($x))."\n"; if(!$c)$fail++;}
$n=0;$mode='live';$last='';
add_filter('pre_http_request',function($p,$a,$url)use(&$n,&$mode,&$last){ if(strpos($url,'api.adanos.com')===false)return $p; $n++;$last=$url;
 $r=function($c,$b){return array('response'=>array('code'=>$c,'message'=>''),'body'=>json_encode($b),'headers'=>array(),'cookies'=>array());};
 if($mode==='live')return $p; if(is_int($mode))return $r($mode,array('detail'=>'x'));
 if($mode==='nodata')return $r(200,array('ticker'=>'ZZZ','company_name'=>null,'found'=>false,'buzz_score'=>null,'mentions'=>null,'bullish_pct'=>null,'bearish_pct'=>null,'trend'=>null));
 if($mode==='unrated')return $r(200,array('ticker'=>'ZZZ','found'=>true,'buzz_score'=>12.5,'mentions'=>2,'bullish_pct'=>null,'bearish_pct'=>null,'trend'=>'stable'));
},10,3);
$sides=array(array(33,16,'bullish'),array(16,33,'bearish'),array(24,24,'neutral'),array(24,22,'neutral'),array(null,null,''));
foreach($sides as $s)ok("side {$s[0]}/{$s[1]}",adanos_rsi_sentiment_side(array('bullish_pct'=>$s[0],'bearish_pct'=>$s[1]))===$s[2]);
ok('history sorted, without today',adanos_rsi_extract_trend_history(array('daily_trend'=>array(array('date'=>gmdate('Y-m-d'),'buzz_score'=>9),array('date'=>'2026-01-03','buzz_score'=>3),array('date'=>'2026-01-01','buzz_score'=>1),array('date'=>'2026-01-02','buzz_score'=>2))))===array(1.0,2.0,3.0));
ok('symbol $TSLA',adanos_rsi_sanitize_symbol(' $tsla')==='TSLA'); ok('symbol suffix',adanos_rsi_sanitize_symbol('rec.mi')==='REC.MI'); ok('symbol junk',adanos_rsi_sanitize_symbol('A"><b')==='');
ok('symbols max 10',count(adanos_rsi_sanitize_symbols('A,B,C,D,E,F,G,H,I,J,K,A'))===10);
foreach(array('reddit','x','news','polymarket','crypto') as $s){$c=$s==='crypto';
 $d=adanos_rsi_get_stock_widget_payload($s,$c?'BTC':'AAPL',7,false); ok("$s card",!is_wp_error($d)&&$d['buzz_score']>0&&count($d['trend_history'])===6&&$d['summary_value']!==null&&$d['bearish_pct']!==null,$d);
 $d=adanos_rsi_get_trending_widget_payload($s,7,5); ok("$s trending",!is_wp_error($d)&&count($d['rows'])===5,$d);
 $d=adanos_rsi_get_market_widget_payload($s,7); ok("$s market",!is_wp_error($d)&&$d['buzz_score']>0&&count($d['rows'])===5&&$d['activity_value']>0,$d);
 $d=adanos_rsi_get_compare_widget_payload($s,$c?array('BTC','ETH'):array('NVDA','AMD'),7); ok("$s compare",!is_wp_error($d)&&count($d['rows'])===2,$d);}
$d=adanos_rsi_get_stock_widget_payload('news','GOOG',7,false); ok('GOOG answers as GOOGL',!is_wp_error($d)&&$d['ticker']==='GOOGL',$d);
foreach(array('reddit','x','news') as $s){$d=adanos_rsi_get_stock_widget_payload($s,'AAPL',7,true); ok("$s explain",strpos($d['explanation'],'AAPL is trending')===0||strlen($d['explanation'])>40,$d['explanation']);}
echo do_shortcode('[adanos_summary symbol="AAPL"] | [adanos_summary symbol="AAPL" format="brief" source="polymarket"] | [adanos_value symbol="AAPL" field="bullish"] | [adanos_value symbol="AAPL" field="sentiment"] | [adanos_value symbol="AAPL" field="trend"] | [adanos_value symbol="AAPL" field="summary_label" source="polymarket"] | [adanos_trending_text source="crypto"]'),"\n";
$mode='nodata'; ok('no data text',strpos(do_shortcode('[adanos_summary symbol="ZZZA"]'),'no recent Reddit activity')!==false,do_shortcode('[adanos_summary symbol="ZZZA"]')); ok('no data value',do_shortcode('[adanos_value symbol="ZZZA"]')==='');
$mode='unrated'; ok('unrated text',strpos(do_shortcode('[adanos_summary symbol="ZZZB"]'),'no rated sentiment')!==false,do_shortcode('[adanos_summary symbol="ZZZB"]'));
$mode=429;$n=0; $a=do_shortcode('[adanos_value symbol="LIM"]');do_shortcode('[adanos_value symbol="LIM"]'); ok('429 hidden from readers and asked once',$a===''&&$n===1,array($a,$n)); ok('429 noted for admin',strpos(get_option('adanos_rsi_last_error')['message'],'limit')!==false);
wp_set_current_user(1); ok('author sees reason',strpos(do_shortcode('[adanos_value symbol="LIM"]'),'[')===0); wp_set_current_user(0);
$mode=404; $r=adanos_rsi_get_stock_widget_payload('news','NOPE',7,false); ok('404 not an outage',$r->get_error_code()==='adanos_not_covered');
$mode='live';
$req=function($q){$r=new WP_REST_Request('GET','/adanos-rsi/v1/stock-sentiment');$r->set_query_params($q);return rest_do_request($r);};
$n=0;$r=$req(array('ticker'=>'IBM','source'=>'news','days'=>'9')); ok('unsigned: no API call',$r->get_status()===403&&$n===0,array($r->get_status(),$n));
$r=$req(array('ticker'=>array('IBM'),'source'=>'news')); ok('array param safe',$r->get_status()===403);
preg_match('/sig="([^"]+)"/',do_shortcode('[adanos symbol="IBM" source="news" days="9" show_explanation="false"]'),$m);
$r=$req(array('ticker'=>'IBM','source'=>'news','days'=>'9','show_explanation'=>'false','sig'=>$m[1])); ok('signed works',$r->get_status()===200,$r->get_data());
$r=$req(array('ticker'=>'IBM','source'=>'news','days'=>'10','show_explanation'=>'false','sig'=>$m[1])); ok('signature bound to days',$r->get_status()===403);
$r=$req(array('ticker'=>'IBM','source'=>'news','days'=>'9','show_explanation'=>'false')); ok('unsigned served from cache',$r->get_status()===200);
update_option('adanos_rsi_cache_keys',array('adanos_rsi_old','adanos_rsi_old2'),false); $i=adanos_rsi_get_cache_index(); ok('old index read',isset($i['adanos_rsi_old'])&&count($i)===2,$i);
update_option('adanos_rsi_cache_keys',array('k1'=>time()-5,'k2'=>time()+50),false); ok('expired pruned',array_keys(adanos_rsi_get_cache_index())===array('k2'));
$h=do_shortcode('[adanos symbol="AAPL" width="1px;color:red" theme="\"><script>"]'); ok('attributes escaped',strpos($h,'<script')===false&&strpos($h,'color:red')===false,$h);
ok('attribution off by default',strpos($h,'adanos.com')===false);
echo "failures: $fail\n";
exit($fail ? 1 : 0);
