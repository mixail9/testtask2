

define('CRM_URL', '');



function curlRequest($method, $params = []) {
	
	$ch = curl_init(CRM_URL . $method);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params, '', '&'));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_HEADER, false);
	$data = curl_exec($ch);
	curl_close($ch);
	return json_decode($data, true);
}


$params = [
	'filter' => [],
	'select' => ['ID', 'NAME']
];
do {

	$data = null;

	
	try {
		$data = curlRequest('user.get', $params);
		$fixRequests = [];
		foreach($data['result'] as $item) {
			$value = $item['TITLE'];
			if($value && trim($value)) {
				$name = explode(' ', preg_replace('/[\s]{2,}/', ' ', trim($value)));
				if($name && count($name) > 1) {
					$userFields = [
						'ID' => $item['ID'],
						'NAME' => $name[0],
						'SECOND_NAME' => $name[1]
					];
					if($name[2]) {
						$userFields['LAST_NAME'] = $name[2];
					}
					
					$fixRequests['upduser' . $item['ID']] = 'user.update?' . http_build_query($userFields);
				}
			}
		}
		if(count($fixRequests)) {
			curlRequest('batch', ['cmd' => $fixRequests]);
		}
	} catch (\Exception $e) {
	}
	
	$params['start'] = $data['next'];
	

} while($data && $data['next']);
