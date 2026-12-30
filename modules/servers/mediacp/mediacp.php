<?php
use WHMCS\Database\Capsule;
use MediaCP\WHMCS\Panel;
use MediaCP\WHMCS\Usage;

require_once __DIR__ . '/lib/Panel.php';
require_once __DIR__ . '/lib/Usage.php';
require_once __DIR__ . '/lib/Overview.php';

/**
	 * Define module related meta data.
	 *
	 * Values returned here are used to determine module related abilities and
	 * settings.
	 *
	 * @see http://docs.whmcs.com/Provisioning_Module_Meta_Data_Parameters
	 *
	 * @return array
	 */
	function mediacp_MetaData()
	{
		return array(
			'DisplayName' => 'Media Control Panel',
			'APIVersion' => '1.1', // Use API Version 1.1
			'RequiresServer' => true, // Set true if module requires a server to work
			'DefaultNonSSLPort' => '2020', // Default Non-SSL Connection Port
			'DefaultSSLPort' => '2020', // Default SSL Connection Port
            // The display name of the unique identifier to be displayed on the table output
			'ListAccountsUniqueIdentifierDisplayName' => 'Domain',
            // The field in the return that matches the unique identifier
			'ListAccountsUniqueIdentifierField' => 'domain',
            // The config option indexed field from the _ConfigOptions function that identifies the product on the remote system
			'ListAccountsProductField' => 'configoption1',
		);
	}

	function mediacp_ConfigOptions(){

		mediacp_DetectUpgradeDatabase();

		$configarray = array(
			"serviceplugin" => array(
				"FriendlyName" => "Media Service",
				"Type" => "dropdown",
				"Size" => "28",
				"Options" => [
					"Shoutcast 2" => "Shoutcast 2",
					"Shoutcast 198" => "Shoutcast 198",
					"Icecast 2" => "Icecast 2",
					"Icecast 2 KH" => "Icecast 2 KH",
					"NginxRtmp" => "MCP Video",
					"Wowza Streaming Engine" => "Wowza Streaming Engine",
					"Flussonic" => "Flussonic",
					"Audio Transcoder" => "Audio Transcoder",
				],
				"Shoutcast 2,Shoutcast 198,Icecast 2,Icecast 2 KH,Wowza Streaming Engine,Flussonic,NginxRtmp,Audio Transcoder",
				"Description" => "",
				"Default" => "Shoutcast 2",
				'SimpleMode' => true,

			),

			"sourceplugin" => array(
				"FriendlyName" => "Audio AutoDJ Type",
				"Type" => "dropdown",
				"Size" => "28",
				"Options" => "No Source,Liquidsoap,Shoutcast Transcoder V1,Shoutcast Transcoder V2,Ices 0.4 (MP3),Ices 2.0 (OGG),Stream Transcoder V3",
				"Description" => "(Audio Services Only - AutoDJ)",
				"Default" => "No Source",
				'SimpleMode' => true,

			),

			"connections" => array(
				"FriendlyName" => "Limit Connections",
				"Type" => "text",
				"Size" => "28",
				"Description" => "",
				"Default" => "100",
				'SimpleMode' => true,

			),
			"bitrate" => array(
				"FriendlyName" => "Limit Bitrate",
				"Type" => "dropdown",
				"Size" => "28",
				"Description" => "",
				"Options" => "24,32,40,48,56,64,80,96,112,128,160,192,224,256,320,400,480,560,640,720,800,920,1024,1280,1536,1792,2048,2560,3072,3584,4096,4068,5120,5632,6144,6656,7168,7680,8192,9216,10240,11264,12228,13312,14336,99999",
				"Default" => "128",
				'SimpleMode' => true,

			),
			"transfer" => array(
				"FriendlyName" => "Limit Data Transfer",
				"Type" => "text",
				"Size" => "28",
				"Description" => "Enter 0 for unlimited monthly transfer or a value such as 1GB.",
				"Default" => "2TB",
				'SimpleMode' => true,

			),
			"diskusage" => array(
				"FriendlyName" => "Limit Disk Space",
				"Type" => "text",
				"Size" => "28",
				"Description" => "",
				"Default" => "500MB",
				'SimpleMode' => true,
			),
			"servicetype" => array(
				"FriendlyName" => "Video Service Type",
				"Type" => "dropdown",
				"Size" => "28",
				"Description" => "<br />Only applies to Video Streaming services.",
				"Options" => ",Live Streaming,Live Streaming Low Latency,Ondemand Streaming,TV Station,Shoutcast,Live Camera Restream",
				"Default" => "",
				'SimpleMode' => true,
			),
			"usernametype" => array(
				"FriendlyName" => "Username Setting",
				"Type" => "dropdown",
				"Size" => "28",
				"Description" => "",
				"Options" => "Shared Client Email,Individual Accounts",
				"Default" => ""
			),
			"resellerplan" => array(
				"FriendlyName" => "Reseller Plan ID",
				"Type" => "text",
				"Size" => "28",
				"Description" => "<br />Enter Reseller Plan ID or leave blank for normal account.",
				"Default" => ""
			),
		);
		return $configarray;
	}

	function mediacp_GetConfiguration($params){
		$int = 1;
		$DefaultArray = mediacp_ConfigOptions();
		$ConfigArray = array();
		foreach( $DefaultArray as $option => $arr){
			$ConfigArray[$option] = $params['configoption'. $int] ?? '';
			$int++;
		}
		return $ConfigArray;
	}

	function mediacp_AdminServicesTabFieldsGet($params){
		mediacp_checkTableCreation();
		$data = (array) Capsule::table('mod_mediacp_fields')->where('service_id',$params['serviceid'])->first();

		return array(
			"CustomerID" => $data['CustomerID'] ?? 0,
			"ServiceID" => $data['ServiceID'] ?? 0,
			"PublishName" => $data['PublishName'] ?? ''
					//"Service Link" => $data['ServiceLink'],
					//"RTMP Link"	=> $data['RTMP'],
					//"RTSP Link" => $data['RTSP']

		);
	}
	function mediacp_AdminServicesTabFieldsUpdate($params, $dataarray){
		$adminFields = Capsule::table('mod_mediacp_fields')->where('service_id',$params['serviceid']);
		if ( $adminFields->count() == 0 ){
			Capsule::table("mod_mediacp_fields")->insert(['service_id'=>$params['serviceid']]);
		}
		$adminFields->update($dataarray);

	}

	function mediacp_AdminServicesTabFields($params) {
		$ServiceConfig = mediacp_AdminServicesTabFieldsGet($params);
		foreach($ServiceConfig as $Option=>$Val){
			$ServiceConfig[$Option] = "<input type=\"text\" name=\"modulefields[{$Option}]\" value=\"{$Val}\" />";
		}
		return $ServiceConfig;
	}

	function mediacp_AdminServicesTabFieldsSave($params) {
		mediacp_AdminServicesTabFieldsUpdate($params, $_POST['modulefields']);
	}















	/****** MEDIACP FUNCTIONALITY ******/

	function mediacp_ProcessServiceOptions($args, $params){
		/*
			plugin
			sourceplugin
			maxuser
			bitrate
			bandwidth
			quota
		*/

			// Package changes supply resource limits without the original plugin fields.
            $args += ['plugin' => '', 'sourceplugin' => 'No Source'];
			$configoptions = $params['configoptions'] ?? [];
			$customfields = $params['customfields'] ?? [];

			# Plugin / Media Service
			if ( isset($configoptions['Media Service']) )			$args['plugin'] = $configoptions['Media Service'];

			switch($args['plugin']){
				case 'Shoutcast':
				case 'Shoutcast 2':
				$args['plugin'] = 'shoutcast2';
				$args['adminpassword'] = mediacp_generatePassword();
				break;

				case 'Shoutcast 198':
				$args['plugin'] = 'shoutcast198';
				break;

				case 'Icecast':
				case 'Icecast 2':
				$args['plugin'] = 'icecast';
				if (isset($args['password'])) $args['customfields']['source_password'] = $args['password'];
				$args['password'] = mediacp_generatePassword();
				unset($args['adminpassword']);
				break;

				case 'Icecast KH':
				case 'Icecast 2 KH':
				$args['plugin'] = 'icecast_kh';
				if (isset($args['password'])) $args['customfields']['source_password'] = $args['password'];
				$args['password'] = mediacp_generatePassword();
				unset($args['adminpassword']);
				break;

				case 'Audio Transcoder':
				case 'Audio Transcoding':
				case 'Transcoder':
				case 'Shoutcast Transcoder':
				case 'Icecast Transcoder':
				$args['plugin'] = 'AudioTranscoder';
				break;

				case 'Wowza Streaming Engine':
				case 'Wowza':
				case 'Wowza Media Services':
				case 'Flash Media Service':
				case 'Flash Media':
				$args['plugin'] = 'WowzaMedia';
				break;

				case 'Flussonic':
				$args['plugin'] = 'Flussonic';
				break;
				case 'NginxRtmp':
				case 'MCP Video':
				case 'Video Streaming':
				case 'Video':
				$args['plugin'] = 'NginxRtmp';
				break;

				case 'Windows Media Services':
				case 'Windows Media':
				$args['plugin'] = 'windowsMediaServices';
				break;
			}

			# Source
			if ( isset($configoptions['Mountpoints']) )				$args['customfields']['mountpoints'] = (int) $configoptions['Mountpoints'];
			if ( isset($configoptions['AutoDJ Sources']) )			$args['customfields']['maxsources'] = (int) $configoptions['AutoDJ Sources'];
			if ( isset($configoptions['Source']) )					$args['sourceplugin'] = $configoptions['Source'];
			if ( isset($configoptions['AutoDJ']) )					$args['sourceplugin'] = $configoptions['AutoDJ'];

			if ( $args['sourceplugin'] == 'No Source' ){
				unset($args['sourceplugin']);
			}

			if ( isset($args['sourceplugin']) ){

				if ( !isset($args['customfields']['maxsources']) ) $args['customfields']['maxsources'] = 1;

				switch($args['sourceplugin']){

					/** AUTO SELECT **/
					case 'Yes':
					unset($args['sourceplugin']);
					if ( $args['plugin'] == 'shoutcast198' ) $args['sourceplugin'] = 'sctransv2';
					if ( $args['plugin'] == 'shoutcast2' ) $args['sourceplugin'] = 'sctransv2';
					if ( $args['plugin'] == 'icescast2' ) $args['sourceplugin'] = 'sctransv2';
					if ( $args['plugin'] == 'icecast_kh' ) $args['sourceplugin'] = 'sctransv2';
					break;

					/** END BEST MATCHING **/

					case 'sctransv1':
					case 'Shoutcast Transcoder V1':
					$args['sourceplugin'] = 'sctransv1';
					break;
					case 'sctransv2':
					case 'Shoutcast Transcoder V2':
					$args['sourceplugin'] = 'sctransv2';
					break;
					case 'Ices 0.4 (MP3)':
					case 'Ices 0.4':
					case 'Ices':
					case 'ices04':
					$args['sourceplugin'] = 'ices04';
					break;
					case 'Ices 2.0 (OGG)':
					case 'Ices 2.0':
					case 'Ices 2':
					case 'ices20':
					$args['sourceplugin'] = 'ices20';
					break;
					case 'Stream Transcoder V3':
					$args['sourceplugin'] = 'streamtranscoderv3';
					break;
					case 'Liquidsoap':
					$args['sourceplugin'] = 'liquidsoap';
					break;
				}



				# Check Supported AutoDJ
				switch($args['plugin']){
					case 'shoutcast2':
					if ( $args['sourceplugin'] != 'sctransv2' && $args['sourceplugin'] != 'liquidsoap'){
						$args['sourceplugin'] = 'sctransv2';
					}
					break;
					case 'shoutcast198':
					if ( $args['sourceplugin'] != 'sctransv1' &&
						$args['sourceplugin'] != 'sctransv2' &&
						$args['sourceplugin'] != 'liquidsoap' &&
						$args['sourceplugin'] != 'ices04' &&
						$args['sourceplugin'] != 'ices20')
					{
						$args['sourceplugin'] = 'sctransv2';
					}
					break;
					case 'icecast':
					if (
						$args['sourceplugin'] != 'sctransv2' &&
						$args['sourceplugin'] != 'liquidsoap' &&
						$args['sourceplugin'] != 'ices04' &&
						$args['sourceplugin'] != 'ices20')
					{
						$args['sourceplugin'] = 'sctransv2';
					}
					break;
					case 'icecast_kh':
					if (
						$args['sourceplugin'] != 'sctransv2' &&
						$args['sourceplugin'] != 'liquidsoap' &&
						$args['sourceplugin'] != 'ices04' &&
						$args['sourceplugin'] != 'ices20')
					{
						$args['sourceplugin'] = 'sctransv2';
					}

					break;
					case 'AudioTranscoder':
					case 'WowzaMedia':
					case 'Flussonic':
					case 'NginxRtmp':
					unset($args['sourceplugin']);
					break;
					case 'windowsMediaServices':
					unset($args['sourceplugin']);
					break;
				}
			}

			# Connections (expects number ONLY)
			if ( isset($configoptions['Connections']) )				$args['maxuser'] = $configoptions['Connections'];
			if ( isset($configoptions['Listeners']) )				$args['maxuser'] = $configoptions['Listeners'];
			if ( isset($configoptions['Viewers']) )					$args['maxuser'] = $configoptions['Viewers'];
			if ( isset($configoptions['Maximum Users']) )			$args['maxuser'] = $configoptions['Maximum Users'];
			if ( isset($configoptions['Maximum Listeners']) )		$args['maxuser'] = $configoptions['Maximum Listeners'];
			if ( isset($configoptions['Maximum Viewers']) )			$args['maxuser'] = $configoptions['Maximum Viewers'];

			$args['maxuser']	= preg_replace("/[^0-9]/i",'', $args['maxuser']); # VALIDATION
			$args['maxuser']	= (empty($args['maxuser'])?9999:$args['maxuser']); # VALIDATION

			# Bitrate (expects 0-99999Kbps)
			if ( isset($configoptions['Bitrate']) )					$args['bitrate'] = $configoptions['Bitrate'];
			if ( isset($configoptions['Maximum Bitrate']) )			$args['bitrate'] = $configoptions['Maximum Bitrate'];

			$args['bitrate']	= preg_replace("/[^0-9]/i",'', $args['bitrate']);	# VALIDATION

			# Disk Usage (expects 0-9999MB/GB/TB)
			if ( isset($configoptions['Disk']) )					$args['quota'] = $configoptions['Disk'];
			if ( isset($configoptions['Quota']) )					$args['quota'] = $configoptions['Quota'];
			if ( isset($configoptions['Disk Usage']) )				$args['quota'] = $configoptions['Disk Usage'];
			if ( isset($configoptions['Disk Quota']) )				$args['quota'] = $configoptions['Disk Quota'];

			$args['quota']		= mediacp_ConvertUnitsToMegabyte($args['quota']); # VALIDATION

			# Bandwidth
			if ( isset($configoptions['Bandwidth']) )				$args['bandwidth'] = $configoptions['Bandwidth'];
			if ( isset($configoptions['Transfer']) )				$args['bandwidth'] = $configoptions['Transfer'];
			if ( isset($configoptions['Data Transfer']) )			$args['bandwidth'] = $configoptions['Data Transfer'];

			$args['bandwidth']	= mediacp_ConvertUnitsToMegabyte($args['bandwidth']); # VALIDATION

            # Stream Auth
			if ( isset($configoptions['Stream Auth']) )	             $args['streamauth'] = (strtolower($configoptions['Stream Auth'])=='yes'||$configoptions['Stream Auth']==1?'enabled':'disabled');
			if ( isset($configoptions['Stream Authentication']) )	 $args['streamauth'] = (strtolower($configoptions['Stream Authentication'])=='yes'||$configoptions['Stream Authentication']==1?'enabled':'disabled');
			if ( isset($configoptions['Listener Authentication']) )	 $args['streamauth'] = (strtolower($configoptions['Listener Authentication'])=='yes'||$configoptions['Listener Authentication']==1?'enabled':'disabled');


			if ( isset($configoptions['Geo Locking']) )				$args['customfields']['geolock'] = (strtolower($configoptions['Geo Locking'])=='yes'||$configoptions['Geo Locking']==1?1:0);
			if ( isset($configoptions['Country Locking']) )			$args['customfields']['geolock'] = (strtolower($configoptions['Country Locking'])=='yes'||$configoptions['Country Locking']==1?1:0);
			if ( isset($configoptions['Geolock']) )			    $args['customfields']['geolock'] = (strtolower($configoptions['Geolock'])=='yes'||$configoptions['Geolock']==1?1:0);

			# Historical Reporting
			if ( isset($configoptions['Reporting']) )				$args['customfields']['reporting'] = (strtolower($configoptions['Reporting'])=='yes'?'Enabled':'Disabled');
			if ( isset($configoptions['Historical Reporting']) )	$args['customfields']['reporting'] = (strtolower($configoptions['Historical Reporting'])=='yes'?'Enabled':'Disabled');
			if ( isset($configoptions['Advanced Reporting']) )		$args['customfields']['reporting'] = (strtolower($configoptions['Advanced Reporting'])=='yes'?'Enabled':'Disabled');

			# ICES 0.4 SOURCE REENCODE
			if ( isset($configoptions['Source Reencode']) )			$args['customfields']['ices_reencode'] = $configoptions['Source Reencode'];
			if ( isset($configoptions['AutoDJ Reencode']) )			$args['customfields']['ices_reencode'] = $configoptions['AutoDJ Reencode'];

			# Wowza Service Type
			if ( isset($configoptions['Service Type']) )			$args['customfields']['servicetype'] = $configoptions['Service Type'];
			if ( isset($configoptions['Wowza Media Type']) )		$args['customfields']['servicetype'] = $configoptions['Wowza Media Type'];
			if ( isset($configoptions['Flash Media Service']) )		$args['customfields']['servicetype'] = $configoptions['Flash Media Service'];

			# Flussonic / Wowza Service Type -> Shoutcast Extension
			if ( isset($args['customfields']['servicetype']) && $args['customfields']['servicetype'] == 'Shoutcast/Icecast Relay' ) $args['customfields']['servicetype'] = 'Shoutcast';

			if ( 	$args['plugin'] == 'WowzaMedia' &&
				isset($args['customfields']['servicetype']) &&
				$args['customfields']['servicetype'] != 'Live Streaming' &&
				$args['customfields']['servicetype'] != 'Live Streaming Low Latency' &&
				$args['customfields']['servicetype'] != 'TV Station' &&
				$args['customfields']['servicetype'] != 'Ondemand Streaming' &&
				$args['customfields']['servicetype'] != 'Shoutcast' &&
				$args['customfields']['servicetype'] != 'Stream Relay'
			){
				$args['customfields']['servicetype'] = 'Live Streaming';
		}
		if ( 	$args['plugin'] == 'Flussonic' &&
			isset($args['customfields']['servicetype']) &&
			$args['customfields']['servicetype'] != 'Live Streaming' &&
			$args['customfields']['servicetype'] != 'TV Station' &&
			$args['customfields']['servicetype'] != 'Ondemand Streaming'
		){
			$args['customfields']['servicetype'] = 'Live Streaming';
	}
	if ( 	$args['plugin'] == 'NginxRtmp' &&
		isset($args['customfields']['servicetype']) &&
		!in_array($args['customfields']['servicetype'], ['Live Streaming', 'TV Station', 'Relay', 'Ondemand Streaming'])
	){
		$args['customfields']['servicetype'] = 'Live Streaming';
}

			# Wowza VHOST Configuration
if ( isset($customfields['Wowza VHost']) ){
	$args['customfields']['vhost'] = trim($customfields['Wowza VHost']);
}


			# Wowza Live Authentication - live_authentication
if ( isset($configoptions['Live Authentication']) )		$args['customfields']['live_authentication'] = (strtolower($configoptions['Live Authentication'])=='yes'||$configoptions['Live Authentication']==1?'Enabled':'Disabled');

			# Wowza Transcoder Support
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['Transcoder']) )			$args['customfields']['wowza_transcoder'] = (strtolower($configoptions['Transcoder'])=='yes'||$configoptions['Transcoder']==1?'enabled':'disabled');
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['Transcoder Service']) )	$args['customfields']['wowza_transcoder'] = (strtolower($configoptions['Transcoder Service'])=='yes'||$configoptions['Transcoder Service']==1?'enabled':'disabled');
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['Transcoder Profiles']) )	$args['customfields']['transcoder_profiles'] = $configoptions['Transcoder Profiles'];

			# Wowza nDVR
if ( $args['plugin'] == 'Flussonic' && isset($configoptions['nDVR']) )			$args['customfields']['ndvr'] = (strtolower($configoptions['nDVR'])=='yes'||$configoptions['nDVR']==1?'enabled':'disabled');
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['nDVR']) )			$args['customfields']['wowza_ndvr'] = (strtolower($configoptions['nDVR'])=='yes'||$configoptions['nDVR']==1?'enabled':'disabled');
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['nDVR AddOn']) )		$args['customfields']['wowza_ndvr'] = (strtolower($configoptions['nDVR AddOn'])=='yes'||$configoptions['nDVR AddOn']==1?'enabled':'disabled');
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['nDVR Playback']) )	$args['customfields']['wowza_ndvr'] = (strtolower($configoptions['nDVR Playback'])=='yes'||$configoptions['nDVR Playback']==1?'enabled':'disabled');

			# Wowza Live Stream Recording
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['Stream Recording']) )			$args['customfields']['wowza_record'] = (strtolower($configoptions['Stream Recording'])=='yes'||$configoptions['Stream Recording']==1?'enabled':'disabled');
if ( $args['plugin'] == 'WowzaMedia' && isset($configoptions['Live Stream Recording']) )		$args['customfields']['wowza_record'] = (strtolower($configoptions['Live Stream Recording'])=='yes'||$configoptions['Live Stream Recording']==1?'enabled':'disabled');


			# RTMP / RTSP Enabled
if ( isset($configoptions['RTMP']) )					$args['customfields']['rtmpenabled'] = (strtolower($configoptions['RTMP'])=='yes'||$configoptions['RTMP']==1?'yes':'no');
if ( isset($configoptions['RTMP Support']) )			$args['customfields']['rtmpenabled'] = (strtolower($configoptions['RTMP Support'])=='yes'||$configoptions['RTMP Support']==1?'yes':'no');
if ( isset($configoptions['RTMP Service']) )			$args['customfields']['rtmpenabled'] = (strtolower($configoptions['RTMP Service'])=='yes'||$configoptions['RTMP Service']==1?'yes':'no');

			/*
			 * Stream Targets
			 */
			$streamTargets = [];
			if ( mediacp_isEnabledOption($configoptions, 'Stream Publishing') )		$streamTargets = ['Facebook','Youtube','Twitch','Periscope','Icecast','Shoutcast','RTMP'];
			if ( mediacp_isEnabledOption($configoptions, 'Facebook Publishing') )		$streamTargets[] = 'Facebook';
			if ( mediacp_isEnabledOption($configoptions, 'Icecast Publishing') )		$streamTargets[] = 'Icecast';
			if ( mediacp_isEnabledOption($configoptions, 'Shoutcast Publishing') )		$streamTargets[] = 'Shoutcast';
			if ( mediacp_isEnabledOption($configoptions, 'Periscope Publishing') )		$streamTargets[] = 'Periscope';
			if ( mediacp_isEnabledOption($configoptions, 'Twitch Publishing') )		$streamTargets[] = 'Twitch';
			if ( mediacp_isEnabledOption($configoptions, 'Youtube Publishing') )		$streamTargets[] = 'Youtube';
			if ( mediacp_isEnabledOption($configoptions, 'RTMP Publishing') )		$streamTargets[] = 'RTMP';
			if ( count($streamTargets) > 0 ) $args['customfields']['streamtargets'] = $streamTargets;

			if ( isset($configoptions['Stream Targets']) )			$args['customfields']['stream_targets_limit'] = (int) $configoptions['Stream Targets'];
			if ( isset($configoptions['# Stream Targets']) )			$args['customfields']['stream_targets_limit'] = (int) $configoptions['# Stream Targets'];

			/*
			 * Stream Proxy
			 * server_proxy
			 */
			if ( isset($configoptions['Stream Proxy']) )					$args['proxy'] = (strtolower($configoptions['Stream Proxy'])=='yes'||$configoptions['Stream Proxy']==1?1:0);

			/** CUSTOM FIELDS **/

			# Publish Name
			if ( isset($customfields['Publish Name']) )	$args['unique_id'] = $customfields['Publish Name'];

			# Wowza -> Shoutcast Stream Name
			if ( isset($customfields['Shoutcast Stream Name']) )		$args['customfields']['shoutcast_streamname'] = $customfields['Shoutcast Stream Name'];
			if ( isset($customfields['Stream Name']) )				$args['customfields']['shoutcast_streamname'] = $customfields['Stream Name'];

			# Wowza -> Restream URL / IPCAM / Shoutcast RESTREAM
			if ( isset($customfields['Shoutcast URL']) )		$args['customfields']['shoutcast_address'] = $customfields['Shoutcast URL'];
			if ( isset($customfields['Icecast URL']) )		$args['customfields']['shoutcast_address'] = $customfields['Icecast URL'];
			if ( isset($customfields['Restream Address']) )	$args['customfields']['shoutcast_address'] = $customfields['Restream Address'];
			if ( isset($customfields['IPCAM URL']) )			$args['customfields']['shoutcast_address'] = $customfields['IPCAM URL'];
			if ( isset($customfields['IPCAM Address']) )		$args['customfields']['shoutcast_address'] = $customfields['IPCAM Address'];

			# Audio Processing
			if ( isset($configoptions['Audio Processor']) )		$args['customfields']['audio_processor'] = $configoptions['Audio Processor'];
			if ( isset($configoptions['Audio Processor Profile']) )	$args['customfields']['audio_processor_profile'] = $configoptions['Audio Processor Profile'];

			return $args;
		}

		function mediacp_isEnabledOption(array $configoptions, $key){
			if ( !array_key_exists($key, $configoptions) ) return false;
			$value = $configoptions[$key];
			return strtolower((string) $value) == 'yes' || (string) $value == '1';
		}

		function mediacp_ConvertUnitsToMegabyte( $value ){
			if ( empty($value) ) return 0;
			if ( strtolower(trim($value)) == 'unlimited' ) return 999999;

			$numeric = (int) preg_replace("/[^0-9]/i",'', $value);
			$unit = strtolower( trim( preg_replace("/[^a-z]/i",'', $value) ) );

			switch($unit){
				case 'kb':			return $numeric / 1024;			break;
				default: case 'mb':	return $numeric;				break;
				case 'gb':			return $numeric * 1024;			break;
				case 'tb':			return $numeric * 1024 * 1024;	break;
			}

			return $numeric;

		}

		function mediacp_generatePassword($length = 12)	{
			return mediacp_generateStrongPassword($length,false,'lud');
		}

		function mediacp_generateStrongPassword($length = 12, $add_dashes = false, $available_sets = 'luds')
		{
			$sets = array();
			if(strpos($available_sets, 'l') !== false)
				$sets[] = 'abcdefghjkmnpqrstuvwxyz';
			if(strpos($available_sets, 'u') !== false)
				$sets[] = 'ABCDEFGHJKMNPQRSTUVWXYZ';
			if(strpos($available_sets, 'd') !== false)
				$sets[] = '23456789';
			if(strpos($available_sets, 's') !== false)
				$sets[] = '!@$%*?';

			$all = '';
			$password = '';
			foreach($sets as $set)
			{
				$password .= $set[array_rand(str_split($set))];
				$all .= $set;
			}

			$all = str_split($all);
			for($i = 0; $i < $length - count($sets); $i++)
				$password .= $all[array_rand($all)];

			$password = str_shuffle($password);

			if(!$add_dashes)
				return $password;

			$dash_len = floor(sqrt($length));
			$dash_str = '';
			while(strlen($password) > $dash_len)
			{
				$dash_str .= substr($password, 0, $dash_len) . '-';
				$password = substr($password, $dash_len);
			}
			$dash_str .= $password;
			return $dash_str;
		}

		function mediacp_DetectUpgradeDatabase(){

			$products = Capsule::table('tblproducts')->where('servertype', 'mediacp');
			if ( $products->count() > 1 ){
				$params = (array) $products->first();

			# Detect if old module currently installed, migrate fields to new format
				if (
					strpos($params['configoption2'] ?? '', 'http') !== FALSE &&
					($params['configoption18'] == 'Email' || $params['configoption18'] == 'WHMCS') &&
					($params['configoption19'] == 'disabled' || $params['configoption19'] == 'enabled') &&
					($params['configoption14'] == 'disabled' || $params['configoption14'] == 'enabled')
				){
					Capsule::table('tblproducts')->where('servertype', 'mediacp')->where('configoption8', 'sctransv1')->update(['configoption8' => 'Shoutcast Transcoder V1']);
					Capsule::table('tblproducts')->where('servertype', 'mediacp')->where('configoption8', 'sctransv2')->update(['configoption8' => 'Shoutcast Transcoder V2']);
					Capsule::table('tblproducts')->where('servertype', 'mediacp')->where('configoption8', 'ices04')->update(['configoption8' => 'Ices 0.4 (MP3)']);
					Capsule::table('tblproducts')->where('servertype', 'mediacp')->where('configoption8', 'ices20')->update(['configoption8' => 'Ices 2.0 (OGG)']);
					Capsule::table('tblproducts')->where('servertype', 'mediacp')->where('configoption8', 'streamtranscoderv3')->update(['configoption8' => 'Stream Transcoder V3']);
					Capsule::statement("UPDATE tblproducts SET
						configoption10=configoption3,
						configoption11=configoption8,
						configoption12=configoption5,
						configoption13=configoption4,
						configoption14=configoption6,
						configoption15=configoption7,
						configoption16=configoption9,
						configoption17=configoption15
						WHERE
						servertype='mediacp'");
					Capsule::statement("UPDATE tblproducts SET
						configoption1=configoption10,
						configoption2=configoption11,
						configoption3=configoption12,
						configoption7=configoption13,
						configoption4=configoption14,
						configoption5=configoption15,
						configoption6=configoption16,
						configoption8='Email',
						configoption9=configoption17,
						configoption10='',	configoption11='',configoption12='',configoption13='',configoption14='',configoption15='',configoption16='',configoption17='',configoption18='',configoption19='',
						configoption20='',configoption21='',configoption22='',configoption23='',configoption24=''
						WHERE
						servertype='mediacp'");

					mediacp_checkTableCreation();

					/** Migrate Passwords from existing accounts **/
					Capsule::statement("INSERT INTO `whmcs_mediacp` (customer_id, sharedpassword)
						SELECT customer_id, reference FROM whmcs_castcontrol
						WHERE NOT EXISTS
						(SELECT 1 FROM whmcs_mediacp as T2 WHERE whmcs_castcontrol.customer_id = T2.customer_id)");

				}
			}

		}

		function mediacp_checkTableCreation() {

			if ( !Capsule::schema()->hasTable('whmcs_mediacp') ){
				Capsule::schema()->create('whmcs_mediacp', function ($table) {
					$table->integer('customer_id');
					$table->text('sharedpassword');
					$table->primary('customer_id');
				});
			}

			if ( !Capsule::schema()->hasTable('mod_mediacp_fields') ){
				Capsule::schema()->create('mod_mediacp_fields', function ($table) {
					$table->integer('service_id');
					$table->integer('CustomerID')->default(0);
					$table->integer('ServiceID')->default(0);
					$table->string('PublishName', 100)->default('');
					$table->text('ServiceLink')->nullable();
					$table->text('RTMP')->nullable();
					$table->text('RTSP')->nullable();
					$table->primary('service_id');
				});
			}

		# Check and upgrade collation
			$result = Capsule::table('information_schema.TABLES')
				->where('TABLE_SCHEMA', Capsule::raw('database()'))
				->where('TABLE_NAME', 'mod_mediacp_fields')
				->where('TABLE_COLLATION', 'utf8mb4_unicode_ci')
				->first();
			if ( !$result ) {
				Capsule::statement("ALTER TABLE mod_mediacp_fields CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
			}
		}

		function mediacp_checkAndUpdateDatabase() {
			mediacp_checkTableCreation();

			$passwordColumn = Capsule::table('information_schema.COLUMNS')
				->select('DATA_TYPE')
				->where('TABLE_SCHEMA', Capsule::raw('database()'))
				->where('TABLE_NAME', 'whmcs_mediacp')
				->where('COLUMN_NAME', 'sharedpassword')
				->first();
			if ( $passwordColumn && !in_array(strtolower($passwordColumn->DATA_TYPE), ['text', 'mediumtext', 'longtext']) ) {
				Capsule::statement('ALTER TABLE `whmcs_mediacp` MODIFY `sharedpassword` TEXT NOT NULL');
			}
		}

		function mediacp_getClientPassword($customer_id){

			mediacp_checkTableCreation();

			if (!is_numeric($customer_id)) return false;

			$row = Capsule::table('whmcs_mediacp')->where('customer_id', $customer_id)->first();
			if ( !$row ){
				Capsule::table('whmcs_mediacp')->insert([
					'customer_id' => $customer_id,
					'sharedpassword' => encrypt(mediacp_generatePassword()),
				]);
				$row = Capsule::table('whmcs_mediacp')->where('customer_id', $customer_id)->first();
			}

			$password = decrypt($row->sharedpassword);
			if ( $password === '' || $password === false || $password === null ){
				$password = mediacp_generatePassword();
				Capsule::table('whmcs_mediacp')
					->where('customer_id', $customer_id)
					->update(['sharedpassword' => encrypt($password)]);
			}
			return $password;
		}

		function mediacp_updateClientPassword($customer_id, $password){
			if (!is_numeric($customer_id)) return false;
			$existing = Capsule::table('whmcs_mediacp')->where('customer_id', $customer_id);
			if ( $existing->count() == 0 ){
				Capsule::table('whmcs_mediacp')->insert([
					'customer_id' => $customer_id,
					'sharedpassword' => encrypt($password),
				]);
				return true;
			}
			$existing->update(['sharedpassword' => encrypt($password)]);
			return true;
		}

function mediacp_TestConnection(array $params)
{
    try {
        (new Panel($params))->profile();
        return ['success' => true];
    } catch (Throwable $e) {
        return ['success' => false, 'error' => mediacp_error($e)];
    }
}

function mediacp_CreateAccount(array $params)
{
    try {
        mediacp_checkAndUpdateDatabase();
        $config = mediacp_GetConfiguration($params);
        $fields = mediacp_AdminServicesTabFieldsGet($params);
        $panel = new Panel($params);
        $profile = $panel->profile();
        $reseller = (int) $config['resellerplan'];
        if ($reseller && empty($profile['account_management'])) {
            return 'Upgrade MediaCP before provisioning reseller accounts.';
        }
        if ($reseller && !$profile['is_admin']) {
            return 'An administrator API key is required to provision reseller accounts.';
        }
        if (($params['status'] ?? '') === 'Active' || $fields['ServiceID']) {
            return 'This WHMCS service already has a MediaCP account. Verify its mapping before provisioning.';
        }
        $client = $params['clientsdetails'];
        $shared = $config['usernametype'] !== 'Individual Accounts';
        $username = $shared ? trim($client['email']) : (trim($params['username']) ?: 'stream' . $params['serviceid']);
        $password = $shared ? mediacp_getClientPassword($params['userid']) : ($params['password'] ?: bin2hex(random_bytes(12)));
        $customer = (int) $fields['CustomerID'];
        if (!$customer && $shared && !$reseller) {
            // Only reuse an account already linked to this client on this WHMCS server.
            $customer = (int) Capsule::table('mod_mediacp_fields as f')
                ->join('tblhosting as h', 'h.id', '=', 'f.service_id')
                ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
                ->where('p.servertype', 'mediacp')->whereIn('p.configoption9', ['', '0'])
                ->where('h.server', $params['serverid'])->where('h.userid', $params['userid'])
                ->where('h.username', $username)->where('f.CustomerID', '>', 0)->value('f.CustomerID');
        }
        if ($customer) {
            $account = $panel->request("user/show/$customer");
            if (($account['username'] ?? '') !== $username || !empty($account['user_level'])
                || (int) ($account['reseller_plan'] ?? 0) !== $reseller) {
                return 'Check the linked MediaCP customer before retrying.';
            }
        } else {
            $data = [
                'username' => $username, 'password' => $password, 'user_email' => $client['email'],
                'name' => trim($client['firstname'] . ' ' . $client['lastname']),
            ];
            if ($reseller) {
                $data['reseller_plan'] = $reseller;
            }
            $result = $panel->request('user/store', $data);
            $customer = (int) ($result['user']['id'] ?? 0);
            if (!$customer || $result['user']['username'] !== $username) {
                return 'Check the newly created MediaCP customer before retrying.';
            }
        }
        mediacp_AdminServicesTabFieldsUpdate($params, ['CustomerID' => $customer]);
        $hosting = Capsule::table('tblhosting')->where('id', $params['serviceid']);
        $hosting->update(['username' => $username, 'password' => encrypt($password)]);
        if ($reseller) {
            $hosting->update(['domain' => 'reseller-' . $customer]);
            return 'success';
        }
        $args = mediacp_ProcessServiceOptions([
            'userid' => $customer, 'plugin' => $config['serviceplugin'], 'sourceplugin' => $config['sourceplugin'],
            'maxuser' => $config['connections'], 'bitrate' => $config['bitrate'],
            'quota' => $config['diskusage'], 'bandwidth' => $config['transfer'],
            'password' => $password, 'adminpassword' => $password,
            'customfields' => ['servicetype' => $config['servicetype']],
        ], $params);
        $args['adminpassword'] = $args['adminpassword'] ?? bin2hex(random_bytes(12));
        if (Panel::isVideo($args)) {
            $args['unique_id'] = $fields['PublishName'] ?: ($args['unique_id'] ?? '');
            if ($args['unique_id'] === '') {
                $args['unique_id'] = bin2hex(random_bytes(8));
            }
            $args['servicetype'] = $args['customfields']['servicetype'] ?: 'Live Streaming';
        } else {
            unset($args['customfields']['servicetype']);
        }
        $result = $panel->request('media-service/store', $args);
        $id = (int) ($result['service_id'] ?? 0);
        if (!$id) {
            return 'MediaCP did not return a service ID. Check the panel before retrying.';
        }
        mediacp_AdminServicesTabFieldsUpdate($params, ['ServiceID' => $id]);
        $service = $panel->service($id, $customer, $username, '', $params['serverhostname']);
        mediacp_AdminServicesTabFieldsUpdate($params, ['PublishName' => $service['unique_id']]);
        $hosting->update(['domain' => Panel::domain($service, $params['serverhostname']), 'dedicatedip' => $params['serverip']]);
        return 'success';
    } catch (Throwable $e) {
        return mediacp_error($e);
    }
}

function mediacp_error(Throwable $error)
{
    return get_class($error) === RuntimeException::class ? $error->getMessage() : 'MediaCP operation failed. Check the service mapping and server configuration.';
}

function mediacp_command(array $params, string $action, array $data = [])
{
    try {
        $panel = new Panel($params);
        $fields = mediacp_AdminServicesTabFieldsGet($params);
        $id = (int) $fields['ServiceID'];
        $customer = (int) $fields['CustomerID'];
        if (!$customer || !$params['username']) {
            return 'Check the MediaCP customer mapping.';
        }
        $reseller = !empty($params['configoption9']);
        if ($reseller || $action === 'password') {
            $account = $panel->request("user/show/$customer");
            if (($account['username'] ?? '') !== $params['username'] || !empty($account['user_level'])
                || $reseller !== !empty($account['reseller_plan']) || ($reseller && !$panel->profile()['is_admin'])) {
                return 'Verify the customer mapping and API permissions.';
            }
            if ($action === 'delete') {
                $panel->request("user/delete/$customer", []);
            } else {
                if ($action === 'password') {
                    if (!$reseller) {
                        $panel->service($id, $customer, $params['username'], $params['domain'], $params['serverhostname']);
                    }
                    $change = ['password' => $params['password']];
                } elseif ($action === 'update') {
                    $change = ['reseller_plan' => (int) $params['configoption9']];
                } elseif (in_array($action, ['suspend', 'unsuspend'], true)) {
                    $change = ['activated' => (int) ($action === 'unsuspend')];
                } else {
                    return 'This action requires a streaming service.';
                }
                $panel->request("user/update-account/$customer", ['username' => $params['username']] + $change);
                if ($action === 'password' && $params['configoption8'] !== 'Individual Accounts') {
                    mediacp_updateClientPassword($params['userid'], $params['password']);
                }
            }
        } else {
            $panel->profile();
            $panel->service($id, $customer, $params['username'], $params['domain'], $params['serverhostname']);
            try {
                $panel->request("$id/media-service/$action", $data);
            } catch (RuntimeException $e) {
                // Some plugins return an empty suspension response after saving the reason.
                if ($action !== 'suspend' || empty($panel->service($id, $customer, $params['username'], $params['domain'], $params['serverhostname'])['suspended'])) {
                    throw $e;
                }
            }
        }
        if ($action === 'delete') {
            // Keep the verified customer link for re-provisioning. Only reseller termination deletes the user.
            mediacp_AdminServicesTabFieldsUpdate($params, ['CustomerID' => $reseller ? 0 : $customer, 'ServiceID' => 0, 'PublishName' => '']);
        }
        return 'success';
    } catch (Throwable $e) {
        return mediacp_error($e);
    }
}

function mediacp_ChangePassword($params)
{
    return mediacp_command($params, 'password');
}

function mediacp_TerminateAccount($params)
{
    return mediacp_command($params, 'delete');
}

function mediacp_SuspendAccount($params)
{
    return mediacp_command($params, 'suspend', ['reason' => $params['suspendreason'] ?? 'WHMCS suspension']);
}

function mediacp_UnsuspendAccount($params)
{
    return mediacp_command($params, 'unsuspend', ['reason' => 'WHMCS reactivation']);
}

function mediacp_ChangePackage($params)
{
    $options = mediacp_ProcessServiceOptions([
        'plugin' => '', 'sourceplugin' => 'No Source', 'maxuser' => $params['configoption3'],
        'bitrate' => $params['configoption4'], 'bandwidth' => $params['configoption5'], 'quota' => $params['configoption6'],
    ], $params);
    unset($options['plugin'], $options['sourceplugin'], $options['unique_id'], $options['password'], $options['adminpassword']);
    $custom = $options['customfields'] ?? [];
    unset($options['customfields'], $custom['servicetype']);
    return mediacp_command($params, 'update', $options + $custom);
}

function mediacp_ClientAreaCustomButtonArray($params = [])
{
    if (!empty($params['configoption9'])) {
        return [];
    }
    return ['Restart Service' => 'restart', 'Stop Service' => 'stop', 'Restart Source' => 'restartsource', 'Stop Source' => 'stopsource'];
}

function mediacp_AdminCustomButtonArray($params = [])
{
    return mediacp_ClientAreaCustomButtonArray($params) + ['Update Usage' => 'UsageUpdate'];
}

function mediacp_restart($params)
{
    return mediacp_command($params, 'restart-service');
}

function mediacp_stop($params)
{
    return mediacp_command($params, 'stop-service');
}

function mediacp_restartsource($params)
{
    return mediacp_command($params, 'restart-source');
}

function mediacp_stopsource($params)
{
    return mediacp_command($params, 'stop-source');
}

function mediacp_AdminLink($params)
{
    try {
        $url = htmlspecialchars((new Panel($params))->origin(), ENT_QUOTES, 'UTF-8');
        return '<a href="' . $url . '/" target="_blank" rel="noopener noreferrer">Login to Control Panel</a>';
    } catch (RuntimeException $e) {
        return '';
    }
}

function mediacp_LoginLink($params)
{
    echo mediacp_AdminLink($params);
}

function mediacp_ListAccounts(array $params)
{
    try {
        $panel = new Panel($params);
        $profile = $panel->profile();
        $users = [];
        $accounts = [];
        foreach ($panel->users() as $user) {
            $users[$user['id']] = $user;
            if ($profile['is_admin'] && !empty($user['reseller_plan']) && empty($user['user_level'])) {
                $domain = 'reseller-' . $user['id'];
                $accounts[] = [
                    'domain' => $domain, 'uniqueIdentifier' => $domain, 'username' => $user['username'],
                    'email' => $user['user_email'], 'product' => 'Reseller',
                    'status' => !empty($user['activated']) ? 'Active' : 'Suspended', 'primaryip' => $params['serverip'],
                ];
            }
        }
        $owners = $profile['is_admin'] ? [0] : array_unique(array_merge([$profile['id']], array_keys($users)));
        foreach ($owners as $owner) {
            foreach ($panel->services($owner === $profile['id'] ? 0 : $owner) as $row) {
                $domain = Panel::domain($row, $params['serverhostname']);
                $accounts[] = [
                    'domain' => $domain, 'uniqueIdentifier' => $domain, 'username' => $row['owner'],
                    'email' => $users[$row['user_id']]['user_email'] ?? '', 'product' => Panel::product($row['plugin']),
                    'status' => !empty($row['suspended']) ? 'Suspended' : 'Active', 'primaryip' => $params['serverip'],
                ];
            }
        }
        return ['success' => true, 'accounts' => $accounts];
    } catch (Throwable $e) {
        return ['success' => false, 'error' => mediacp_error($e)];
    }
}

function mediacp_MetricProvider($params)
{
    require_once __DIR__ . '/lib/MetricsProvider.php';
    return new MediaCP\WHMCS\MetricsProvider($params);
}

function mediacp_UsageUpdate($params)
{
    try {
        return Usage::update($params);
    } catch (Throwable $e) {
        return mediacp_error($e);
    }
}

function mediacp_ClientArea($params)
{
    return MediaCP\WHMCS\Overview::render($params);
}
