<?php

namespace STiBaRC\STiBaRC;

class API
{

	private $debug;
	private $host;
	private $cdn;
	private $session;
	private $username;
	private $pfp;
	private $banner;
	private $private;
	public $oauthClientUrl;
	private $thumbType;
	private $protocol;

	public function __construct($environment = false, $debug = true, $thumbType = 'png', $protocol = 'https://')
	{
		// debug vars
		$this->debug = $debug;
		$this->debug ? error_reporting(E_ALL) : "";
		$this->thumbType = $thumbType;
		$this->protocol = $protocol;

		switch ($environment) {
			default:
			case "development":
				$this->host = "https://api-dev.stibarc.com";
				$this->cdn = $this->protocol . "cdn-dev.stibarc.com";
				$this->oauthClientUrl = "https://dev.stibarc.com/oauth/authorize/?client_id=16ff1471b084a90f692a4188758b7777&response_type=token&scope=all";
				break;
			case "staging":
				$this->host = "https://api-staging.stibarc.com";
				$this->cdn = $this->protocol . "cdn-staging.stibarc.com";
				$this->oauthClientUrl = "https://stibarc.com/oauth/authorize/?client_id=b5543b27a9fac3ad509d0168cee7d8cf&response_type=token&scope=all";
				break;
			case "production":
				$this->host = "https://api.stibarc.com";
				$this->cdn = $this->protocol . "cdn.stibarc.com";
				$this->oauthClientUrl = "https://stibarc.com/oauth/authorize/?client_id=b5543b27a9fac3ad509d0168cee7d8cf&response_type=token&scope=all";
				break;
		}

		$this->session = $_SESSION["sess"] ?? null;
		$this->username = $_SESSION["username"] ?? null;
		$this->pfp = $_SESSION["pfp"] ?? $this->cdn . "/pfp/default.png";
		$this->banner = $_SESSION["banner"] ?? $this->cdn . "/banner/default.png";
		$this->private = $_SESSION["private"] ?? null;
	}

	public function __destruct()
	{
		// object destruct
	}

	public function defaultBannerUrl()
	{
		return $this->cdn . '/banner/default.png.thumb.' . $this->thumbType;
	}

	public function apiHost()
	{
		return $this->host;
	}

	public function cdnHost()
	{
		return $this->cdn;
	}

	public function clearSess()
	{
		$_SESSION = array();
		$this->session = null;
		$this->username = null;
		$this->pfp = $this->cdn . "/pfp/default.png";
		$this->banner = $this->cdn . "/banner/default.png";
		$this->private = null;
	}

	public function setSess($session = null)
	{
		$this->session = $session;
		$_SESSION["sess"] = $this->session;
	}

	public function request($url = null, $type = "GET", $post_data = [], $file = [], $headers = [])
	{
		// initialize curl
		$ch = curl_init();
		// set options
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		// set url
		curl_setopt($ch, CURLOPT_URL, $url);
		// set user agent //
		curl_setopt($ch, CURLOPT_USERAGENT, 'STiBaRC PHP');
		// send post data if post request
		if ($type == "POST") {
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
			if (!empty($file)) {
				switch ($file['error']) {
					case UPLOAD_ERR_OK:
						break;
					case UPLOAD_ERR_NO_FILE:
						echo 'No file sent.';
					case UPLOAD_ERR_INI_SIZE:
					case UPLOAD_ERR_FORM_SIZE:
						echo 'Exceeded filesize limit.';
					default:
						echo 'Unkown file upload error.';
				}
				$headers[] = 'Origin: https://stibarc.com';
				curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
				$fileContent = file_get_contents($file["tmp_name"]);
				curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
			} else {
				curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Origin: https://stibarc.com']);
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_data));
			}
		}

		// get response
		$result = curl_exec($ch);
		// get errors
		$curl_errno = curl_errno($ch);
		$curl_error = curl_error($ch);
		// get content header //
		$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
		if ($curl_errno > 0)
			echo "cURL Error ($curl_errno): $curl_error\n";
		return $result;
	}

	public function getAnnouncement()
	{
		$response = $this->request($this->host . "/v4/getannouncement.sjs");

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to fetch announcement: " . $response : "";
		}
		return $responseJSON->announcement ?? false;
	}

	public function getPosts(
		$postsToReturn = 20,
		$returnTotalPosts = true,
		$returnGlobal = true,
		$returnFollowed = true,
		$useLastSeenGlobal = true,
		$useLastSeenFollowed = true,
		$lastSeenGlobalPost = false,
		$lastSeenFollowedPost = false
	) {
		$body = [
			"postsToReturn" => $postsToReturn,
			"returnTotalPosts" => $returnTotalPosts,
			"returnGlobal" => $returnGlobal,
		];

		if ($lastSeenGlobalPost && $useLastSeenGlobal)
			$body["lastSeenGlobalPost"] = $lastSeenGlobalPost;
		if ($this->session && $lastSeenFollowedPost && $useLastSeenFollowed)
			$body["lastSeenFollowedPost"] = $lastSeenFollowedPost;
		if ($this->session && $returnFollowed)
			$body["returnFollowed"] = $returnFollowed;
		if ($this->session)
			$body["session"] = $this->session;

		$response = $this->request($this->host . "/v4/getposts.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to fetch posts: " . $response : "";
		}
		return $responseJSON ?? false;
	}

	public function getPost($postId = null)
	{
		$body = [
			"id" => $postId
		];
		if ($this->session)
			$body["session"] = $this->session;

		$response = $this->request($this->host . "/v4/getpost.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to fetch post: " . $response : "";
		}
		return $responseJSON ?? false;
	}

	public function getUser($username = '')
	{
		$body = [
			"username" => $username
		];
		if ($this->session)
			$body["session"] = $this->session;

		$response = $this->request($this->host . "/v4/getuser.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to fetch user: " . $response : "";
		}
		return $responseJSON ?? false;
	}

	public function search($query = null)
	{
		$body = [
			"query" => $query
		];

		$response = $this->request($this->host . "/v4/search.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to fetch search results: " . $response : "";
		}
		return $responseJSON ?? false;
	}

	public function login($username = null, $password = null)
	{
		$body = [
			'username' => $username,
			'password' => $password
		];

		$response = $this->request($this->host . "/v4/login.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		$errorText = false;
		if ($responseJSON->status !== "ok") {
			switch ($responseJSON->errorCode) {
				case "totpr":
					$errorText = "2FA code required";
				case "iuop":
					$errorText = "Invalid username or password";
				case "itotp":
					$errorText = "Invalid 2FA code";
				case "banned":
					$errorText = "User is banned";
				default:
					$errorText = "Failed to login";
			}
		}
		if (!$errorText) {
			$this->session = $responseJSON->session;
			$this->username = $responseJSON->username;
			$pfpUrl = $responseJSON->user->fullPfp;
			$this->pfp = $pfpUrl . '.thumb.' . $this->thumbType;
			$this->banner = $responseJSON->banner;
			$this->private = $responseJSON->private;
			$_SESSION["sess"] = $this->session;
			$_SESSION["username"] = $this->username;
			$_SESSION["pfp"] = $this->pfp;
			$_SESSION["banner"] = $this->banner;
			$_SESSION["private"] = $this->private;
			return [
				"error" => false,
				"session" => $this->session,
				"username" => $this->username,
				"pfp" => $this->pfp,
				"banner" => $this->banner,
				"private" => $this->private
			];
		} else {
			return [
				"error" => $responseJSON->error,
				"errorText" => $errorText
			];
		}
	}

	public function logout()
	{
		$body = [
			"session" => $this->session
		];

		$response = $this->request($this->host . "/v4/logout.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to logout: " . $response : "";
		}
		$this->clearSess();
		return $responseJSON ?? false;
	}

	public function getPrivateData()
	{
		$body = [
			"session" => $this->session
		];

		$response = $this->request($this->host . "/v4/getprivatedata.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		$errorText = false;
		if ($responseJSON->status !== "ok") {
			switch ($responseJSON->errorCode) {
				case "is":
					$errorText = "Invalid Session";
					$this->clearSess();
				default:
					$errorText = "Failed to login";
			}
		}
		if (!$errorText) {
			$this->username = $responseJSON->user->username;
			$pfpUrl = $responseJSON->user->fullPfp;
			$this->pfp = $pfpUrl . '.thumb.' . $this->thumbType;
			echo $this->pfp;
			$this->banner = $responseJSON->user->banner;
			$this->private = $responseJSON->user->private;
			$_SESSION["sess"] = $this->session;
			$_SESSION["username"] = $this->username;
			$_SESSION["pfp"] = $this->pfp;
			$_SESSION["banner"] = $this->banner;
			$_SESSION["private"] = $this->private;
			return $responseJSON;
		} else {
			return [
				"error" => $responseJSON->error,
				"errorText" => $errorText
			];
		}
	}

	public function vote($postId = null, $target = null, $vote = null, $commentId = false)
	{

		$body = [
			"session" => $this->session,
			"id" => $postId,
			"target" => $target,
			"vote" => $vote
		];

		if ($target == "comment" && $commentId)
			$body["commentId"] = $commentId;

		$response = $this->request($this->host . "/v4/vote.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to fetch posts: " . $response : "";
		}

		return $responseJSON ?? false;
	}

	public function followUser($username = null)
	{

		$body = [
			"session" => $this->session,
			"username" => $username
		];

		$response = $this->request($this->host . "/v4/followuser.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to fetch posts: " . $response : "";
		}

		return $responseJSON ?? false;
	}

	public function postComment($postId = null, $content = "", $attachments = false)
	{

		$body = [
			"session" => $this->session,
			"id" => $postId,
			"content" => $content
		];

		// if ($content)
		// 	$body["content"] = $content;
		if ($attachments)
			$body["attachments"] = $attachments;

		print_r($body);
		$response = $this->request($this->host . "/v4/postcomment.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to post comment: " . $response : "";
		}

		return $responseJSON ?? false;
	}

	public function newPost($title = "", $content = "", $attachments = false, $privatePost = "")
	{

		$body = [
			"session" => $this->session,
			"title" => $title
		];

		if ($content)
			$body["content"] = $content;
		if ($attachments)
			$body["attachments"] = $attachments;
		if (isset($privatePost))
			$body["private"] = $privatePost;

		$response = $this->request($this->host . "/v4/newpost.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to createpost: " . $response : "";
		}

		return $responseJSON ?? false;
	}

	public function edit(
		$postId = null,
		$target = null,
		$title = false,
		$commentId = false,
		$content = "",
		$attachments = false,
		$deleted = false,
		$privatePost = null
	) {

		$body = [
			"session" => $this->session,
			"id" => $postId,
			"target" => $target,
		];

		if ($title)
			$body["title"] = $title;
		if ($commentId)
			$body["commentId"] = $commentId;
		if ($content)
			$body["content"] = $content;
		if ($attachments)
			$body["attachments"] = $attachments;
		if (isset($deleted))
			$body["deleted"] = $deleted;
		if (isset($privatePost))
			$body["private"] = $privatePost;

		$response = $this->request($this->host . "/v4/edit.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to edit: " . $response : "";
		}

		return $responseJSON ?? false;
	}

	public function uploadFile($file = null, $usage = null)
	{

		$headers = [
			"Content-Type: " . $file["type"],
			"X-Session-Key: " . $this->session,
			"X-File-Usage: " . $usage
		];

		echo '==uploading file==';

		$response = $this->request($this->host . "/v4/uploadfile.sjs", "POST", file: $file, headers: $headers);

		print_r($response);
		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to upload file: " . $response : '';
		}

		return $responseJSON ?? false;
	}

	public function editProfile(
		$pfp = null,
		$banner = null,
		$name = '',
		$email = '',
		$birthday = '',
		$bio = '',
		$pronouns = '',
		$displayName = null,
		$displayEmail = null,
		$displayBirthday = null,
		$displayBio = null,
		$displayPronouns = null,
		$block = null,
		$displayBlock = null,
		$privateProfile = null,
		$changePostVisibility = null
	) {

		$body = [
			"session" => $this->session,
		];

		if (isset($pfp))
			$body["pfp"] = $pfp;
		if (isset($banner))
			$body["banner"] = $banner;
		$body["name"] = $name;
		$body["email"] = $email;
		$body["birthday"] = $birthday;
		$body["bio"] = $bio;
		$body["pronouns"] = $pronouns;
		$body["block"] = $block;

		// True or false
		$body["displayName"] = $displayName || false;
		$body["displayEmail"] = $displayEmail || false;
		$body["displayBirthday"] = $displayBirthday || false;
		$body["displayBio"] = $displayBio || false;
		$body["displayPronouns"] = $displayPronouns || false;
		$body["private"] = $privateProfile || false;
		$body["displayBlock"] = $displayBlock || false;
		$body["changePostVisibility"] = $changePostVisibility || false;

		$response = $this->request($this->host . "/v4/editprofile.sjs", "POST", $body);

		$responseJSON = json_decode($response);

		if ($responseJSON->status !== "ok") {
			echo $this->debug ? "Failed to edit profile: " . $response : "";
		}

		return $responseJSON ?? false;
	}
}
