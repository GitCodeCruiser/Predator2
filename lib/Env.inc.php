<?php

date_default_timezone_set('America/Chicago');
error_reporting(E_ALL ^ E_NOTICE);


class Env {
	var $site;
	var $db;
	var $testing;
	var $phone;

	function Env() {
		 if ($_SERVER['SERVER_NAME'] == 'adev.pompeii3.com') {
			$this->nodb=0;
			$this->production=0;
			$this->test=0;
			$this->dev=1;
			$this->site['type']="dev"; //test,prod,dev
			$this->site['name']="dev";
			$this->site['server_name'] = 'adev.pompeii3.com';
			$this->site['cc'] = 'richard@rhconsultingllc.com';
			$this->site['http'] = 'http://adev.pompeii3.com';
            $this->site['support_url'] = 'http://sdev.pompeii3.com';
			$this->site['login'] = $this->site['http'] . "/index.php?mode=access_login";
			$this->site['log_file'] = 'admin.dev.'.date('Y-m-d').'.log';
			$this->site['diamond_cleanup_file'] = '/share/sites/adev.pompeii3.com/htwritable/cleanup.csv';
            $this->site['return_dir'] = "/htwritable/uploads";

			if (isset($_SERVER['HTTP_USER_AGENT'])) {
                        $this->site['log_dir'] = "/log";
                        $this->site['document_root'] = "/htdocs";
                        $this->site['label_dir'] = "/tmp";
                        }
                        else {
                        $this->site['log_dir'] = "/share/sites/adev.pompeii3.com/log";
                        $this->site['document_root'] = "/share/sites/adev.pompeii3.com/htdocs";
                        $this->site['label_dir'] = "/share/sites/adev.pompeii3.com/tmp";
                        }


			$this->channel['key'] =  "c5b49a40-37d5-49d9-bb67-6c356822c563";
			$this->channel['account_id'] = "13fc32c7-ab89-4116-8cc2-e0ade3d93606";
			$this->channel['password'] =  "Starter1@";
			$this->channel['log_file'] =  $this->site['log_dir']."/channel.dev.".date('Y-m-d').".log";

			$this->channel2['key'] =  "c5b49a40-37d5-49d9-bb67-6c356822c563";
			$this->channel2['account_id'] = "dd80c7e8-c9b3-4576-a449-7946178fae97";
			$this->channel2['password'] =  "Starter1@";
			$this->channel2['log_file'] =  $this->site['log_dir']."/channel.ca.dev.".date('Y-m-d').".log";


            # get these in the dev console for the APP that was created.
			$this->etsy['key'] = "815n3evx2j9kag7ovfkeaj54";
			$this->etsy['secret'] = "ne2li87qlb";
			# use the above with etsy/get_verification_code.php to get a code, to then get these.
			$this->etsy['access_token'] = '324f89056395b2ba6e3fc02e1c9a33';
			$this->etsy['access_token_secret'] = '84bec110a3';
			$this->etsy['log_file'] = $this->site['log_dir']."/etsy.dev.log";

			//Overstock
			$this->overstock['merchant_key'] = '2B0A2F21-482D-484F-8F3E-C3D14ED01062';
			$this->overstock['auth_key'] = '1DD51AEE-A57B-4A5D-B134-2C02EFF8D1C6';
			$this->overstock['url'] = 'https://sapiqa.overstock.com/api/';
			$this->overstock['log_file'] = $this->site['log_dir']."/overstock.".date('Y-m-d').".log";

			//Overstock - supplieroasis
            $this->oasis['url'] = "https://api.test.supplieroasis.com";
            $this->oasis['username'] = "POMPEII3";
            $this->oasis['password'] = "Scooby86!";

			//Groupon
			$this->groupon['supplier_id'] = '12784';
			$this->groupon['token'] = 'BQdmGL4YLUSBQIrm8jTrcLELSFwSirc';
			$this->groupon['url'] = 'https://scm.commerceinterface.com/api/v2/';
			$this->groupon['log_file'] = $this->site['log_dir']."/groupon.log";

			$this->db['hostname']='127.0.0.1';
			$this->db['name']="admindev1";
			$this->db['username']='admindev1';
			$this->db['password']='O1DjK1Y5xLmbG7jie1dFxSogkmQVn3FI';
		}
		 else if ($_SERVER['SERVER_NAME'] == 'api.pompeii3.com') {
			$this->nodb=0;
			$this->production=1;
			$this->test=0;
			$this->dev=0;
			$this->site['type']="prod"; //test,prod,dev
			$this->site['name']="prod";
			//$this->site['cc'] = 'yutong@pompeii3.com';
			$this->site['server_name'] = 'admin.pompeii3.com';
			$this->site['http'] = 'http://admin.pompeii3.com';
            $this->site['support_url'] = 'http://support.pompeii3.com';
			$this->site['login'] = $this->site['http'] . "/index.php?mode=access_login";
			$this->site['log_file'] = 'web.'.date('Y-m-d').'.log';
			$this->site['diamond_cleanup_file'] = '/share/sites/ex3diamond.com/htwritable/idiamondcloud/cleanup.csv';
            $this->site['return_dir'] = "/htwritable/uploads";
			if (isset($_SERVER['HTTP_USER_AGENT'])) {
			$this->site['log_dir'] = "/log";
			$this->site['document_root'] = "/htdocs";
			$this->site['label_dir'] = "/tmp";
			}
			else {
			$this->site['log_dir'] = "/share/sites/admin.pompeii3.com/log";
			$this->site['document_root'] = "/share/sites/admin.pompeii3.com/htdocs";
			$this->site['label_dir'] = "/share/sites/admin.pompeii3.com/tmp";

			# Temporary
                        #$this->site['log_dir'] = "/tmp";
                        #$this->site['label_dir'] = "/tmp";
			}

			#$this->channel['key'] =  "c5b49a40-37d5-49d9-bb67-6c356822c563";
			$this->channel['key'] =  "b1b9d1e4-ac2c-41dd-8dc0-ae55db597b2f";
			$this->channel['account_id'] = "13fc32c7-ab89-4116-8cc2-e0ade3d93606";
			#$this->channel['password'] =  "Starter1@";
			$this->channel['password'] =  "1q2s3c4R!";
			$this->channel['log_file'] = $this->site['log_dir']."/channel.".date('Y-m-d').".log";

			$this->channel2023['key'] =  "b1b9d1e4-ac2c-41dd-8dc0-ae55db597b2f";
			$this->channel2023['account_id'] = "13fc32c7-ab89-4116-8cc2-e0ade3d93606";
			$this->channel2023['password'] =  "1q2s3c4R!";
			$this->channel2023['log_file'] = $this->site['log_dir']."/channel.".date('Y-m-d').".log";

			$this->channel2['key'] =  "b1b9d1e4-ac2c-41dd-8dc0-ae55db597b2f";
			$this->channel2['account_id'] = "dd80c7e8-c9b3-4576-a449-7946178fae97";
			$this->channel2['password'] =  "1q2s3c4R!";
			$this->channel2['log_file'] =  $this->site['log_dir']."/channel.ca.".date('Y-m-d').".log";

            # get these in the dev console for the APP that was created.
			$this->etsy['key'] = "of9alb6exqza0eth8prgasxb";
			$this->etsy['secret'] = "2ubk0mvcur";
			# use the above with etsy/get_verification_code.php to get a code, to then get these.
			$this->etsy['access_token'] = '324f89056395b2ba6e3fc02e1c9a33';
			$this->etsy['access_token_secret'] = '84bec110a3';
			$this->etsy['oauth2_access_token'] = '12720798.Aodd5oTfyxwmNNew1WK65YEjzFTVYkCRKt7SXr_VfpUY894nIL5w-mP9tyeSblAftQCq_PuzX7kO6exEnGJb5tPybDV';
			$this->etsy['oauth2_refresh_token'] = '12720798.qTu-hNDshu-LPjfI5UCmzDt59geXnuwQL6oh3b63ybBTMz0TNKa67QycPMUWpgp8OpHwDz4N0aXplgC4m0u1QF35VpC';
			$this->etsy['log_file'] = $this->site['log_dir']."/etsy.prod.".date('Y-m-d').".log";

			//Overstock
			$this->overstock['merchant_key'] = 'DFCE1F57-D0C9-4FB7-A27C-F9959F16A461';
			$this->overstock['auth_key'] = 'F52DC2D3-AB79-44DA-85D0-C6F75399B959';
			$this->overstock['url'] = 'https://sapi.overstock.com/api/';
			$this->overstock['log_file'] = $this->site['log_dir']."/overstock.".date('Y-m-d').".log";


			//Overstock - supplieroasis
            $this->oasis['url'] = "https://api.supplieroasis.com";
            $this->oasis['username'] = "POMPEII3";
            $this->oasis['password'] = "Scooby86!";

			//Groupon
			$this->groupon['supplier_id'] = '12784';
			$this->groupon['token'] = 'BQdmGL4YLUSBQIrm8jTrcLELSFwSirc';
			$this->groupon['url'] = 'https://scm.commerceinterface.com/api/v2/'; 
			$this->groupon['log_file'] = $this->site['log_dir']."/groupon.log";

			$this->db['hostname']='127.0.0.1';
			$this->db['name']="adminprod1";
			$this->db['username']='adminprod1';
			$this->db['password']='O1DjK1Y5xLmbG7jie1dFxSogkmQVn3FI';
		}
		 else if ($_SERVER['SERVER_NAME'] == 'localhost') {
			$this->nodb=0;
			$this->production=0;
			$this->test=0;
			$this->dev=1;
			$this->site['type']="dev"; //test,prod,dev
			$this->site['name']="dev";
			$this->site['cc'] = 'dev2@rhconsultingllc.com';
			$this->site['server_name'] = 'localhost';
			$this->site['http'] = 'http://localhost/pompeii3_admin22';
            $this->site['support_url'] = 'http://localhost/pompeii3_support';
			$this->site['login'] = $this->site['http'] . "/index.php?mode=access_login";
			$this->site['log_dir'] = "e:/xampp/htdocs/pompeii3_admin/logs";
			$this->site['log_file'] = 'web.dev.log';
			$this->site['document_root'] = "e:/xampp/htdocs/pompeii3_admin22";
			$this->site['label_dir'] = "e:/xampp/htdocs/pompeii3_admin/label_pdf";

			$this->channel['key'] =  "c5b49a40-37d5-49d9-bb67-6c356822c563";
			$this->channel['account_id'] = "13fc32c7-ab89-4116-8cc2-e0ade3d93606";
			$this->channel['password'] =  "Starter1@";
			$this->channel['log_file'] =  "e:/xampp/htdocs/pompeii3_admin/logs/channel.dev.log";


			$this->etsy['key'] = "afb9hajdecplvfwjyk76jmum";
			$this->etsy['secret'] = "et20biepsw";
			//$this->etsy['access_token'] = '957381e656e467e03d881c4679463e';
			//$this->etsy['access_token_secret'] = '7e174e7491';
			$this->etsy['log_file'] = $this->site['log_dir']."/etsy.".date('Y-m-d').".log";
			//all scope
			$this->etsy['access_token'] = 'e0218b1f9cdc31ba982ef3391516fc';
			$this->etsy['access_token_secret'] = 'e52036fab1';
			//Overstock
		    $this->overstock['merchant_key'] = 'DFCE1F57-D0C9-4FB7-A27C-F9959F16A461';
			$this->overstock['auth_key'] = 'F52DC2D3-AB79-44DA-85D0-C6F75399B959';
			$this->overstock['url'] = 'https://sapi.overstock.com/api/';
            $this->site['return_dir'] = "e:/xampp/htdocs/returns";

			$this->overstock['log_file'] = $this->site['log_dir']."/overstock.".date('Y-m-d').".log";
			//Groupon
			$this->groupon['supplier_id'] = '12784';
			$this->groupon['token'] = 'BQdmGL4YLUSBQIrm8jTrcLELSFwSirc';
			$this->groupon['url'] = 'https://scm.commerceinterface.com/api/v2/';
			$this->groupon['log_file'] = $this->site['log_dir']."/groupon.".date('Y-m-d').".log";

			$this->db['hostname']='localhost';
			$this->db['name']="pompeii";
			$this->db['username']='root';
			$this->db['password']='';
		}

	}

	function log_msg($mixed, $prefix="", $var="") {

		if (is_array($mixed)) {
			$mixed = print_r($mixed,true);
		}
		else if (is_object($mixed)) {
			$mixed = var_export($mixed,true);
		}

		$d = date("Y-m-d H:i:s",time() );
		$f = $this->site['log_dir'] . "/" . $this->site['log_file'];

		$msg = $d . " - " . $prefix . "\n";
		if ($prefix)
		error_log($msg, 3, $f);

		if ($var)
		$msg = $d . " - " . $var . " - " . $mixed . "\n";
		else
		$msg = $d . " - " . $mixed . "\n";
		error_log($msg, 3, $f);
	}

	function javascript() {
		echo "<!-- global variables --> \n";
		echo "<script>  \n";
		echo "DEV=" . $this->dev . "; \n";
		echo "PROD=" . $this->production . "; \n";
		echo "</script> \n";
	}

}
