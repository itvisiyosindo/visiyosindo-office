<?php  
 
	function penyebut($nilai) {
		$nilai = abs($nilai);
		$huruf = array("", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas");
		$temp = "";
		if ($nilai < 12) {
			$temp = " ". $huruf[$nilai];
		} else if ($nilai <20) {
			$temp = penyebut($nilai - 10). " Belas";
		} else if ($nilai < 100) {
			$temp = penyebut($nilai/10)." Puluh". penyebut($nilai % 10);
		} else if ($nilai < 200) {
			$temp = " Seratus" . penyebut($nilai - 100);
		} else if ($nilai < 1000) {
			$temp = penyebut($nilai/100) . " Ratus" . penyebut($nilai % 100);
		} else if ($nilai < 2000) {
			$temp = " Seribu" . penyebut($nilai - 1000);
		} else if ($nilai < 1000000) {
			$temp = penyebut($nilai/1000) . " Ribu" . penyebut($nilai % 1000);
		} else if ($nilai < 1000000000) {
			$temp = penyebut($nilai/1000000) . " Juta" . penyebut($nilai % 1000000);
		} else if ($nilai < 1000000000000) {
			$temp = penyebut($nilai/1000000000) . " Milyar" . penyebut(fmod($nilai,1000000000));
		} else if ($nilai < 1000000000000000) {
			$temp = penyebut($nilai/1000000000000) . " Trilyun" . penyebut(fmod($nilai,1000000000000));
		}     
		return $temp;
	}
 
	function terbilang($kode, $nilai) {
		if($nilai<0) {
			$hasil = "Minus ". trim(penyebut($nilai));
		} else {
			$hasil = trim(penyebut($nilai));
		}
		
		if($kode == 1){
			$hasil .= " Rupiah";
		}else if($kode == 2){
			$hasil .= " Dollar";
		}
		return $hasil;
	}

	if (!function_exists('penyebut_en')) {
		function penyebut_en($n) {
			$n = (int) floor(abs($n));
			if ($n === 0) {
				return 'Zero';
			}
			$ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
				'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
			$tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
			$scales = [
				1000000000000 => 'Trillion',
				1000000000    => 'Billion',
				1000000       => 'Million',
				1000          => 'Thousand',
				100           => 'Hundred',
			];
			foreach ($scales as $val => $label) {
				if ($n >= $val) {
					$q = (int) floor($n / $val);
					$r = $n % $val;
					$part = penyebut_en($q) . ' ' . $label;
					return $r > 0 ? ($part . ' ' . penyebut_en($r)) : $part;
				}
			}
			if ($n >= 20) {
				$t = (int) floor($n / 10);
				$r = $n % 10;
				return $r > 0 ? ($tens[$t] . '-' . $ones[$r]) : $tens[$t];
			}
			return $ones[$n];
		}
	}

	if (!function_exists('terbilang_en')) {
		function terbilang_en($amount, $currency = 'USD') {
			$amount = (float) $amount;
			$neg = $amount < 0;
			$abs = round(abs($amount), 2);
			$whole = (int) floor($abs);
			$cents = (int) round(($abs - $whole) * 100);
			if ($cents === 100) {
				$whole++;
				$cents = 0;
			}
			$curr = strtoupper(trim((string) $currency)) ?: 'USD';
			$currNames = [
				'IDR' => 'Indonesian Rupiah',
				'USD' => 'US Dollars',
				'SGD' => 'Singapore Dollars',
				'EUR' => 'Euros',
				'JPY' => 'Japanese Yen',
				'CNY' => 'Chinese Yuan',
			];
			$unit = isset($currNames[$curr]) ? $currNames[$curr] : $curr;
			$words = penyebut_en($whole) . ' ' . $unit;
			if ($cents > 0) {
				$words .= ' and ' . penyebut_en($cents) . ' Cents';
			}
			$words .= ' Only';
			return $neg ? ('Minus ' . $words) : $words;
		}
	}
 
?>