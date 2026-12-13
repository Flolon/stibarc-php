<?php

namespace STiBaRC\STiBaRC;

class UserBlock
{

	private $userData;
	private $thumbType;

	public function __construct($userData = null, $thumbType = 'png')
	{
		$this->userData = $userData;
		$this->thumbType = $thumbType;
	}

	public function user()
	{
		$api = new API();
		$user = $this->userData;
		$username = $this->userData->username;
		$birthday = null;
		if ($user->birthday)
			$birthday = strtotime($user->birthday);
		$followerUsernames = [];
		$followingUsernames = [];
		foreach ($user->followers as $follower) {
			array_push($followerUsernames, htmlspecialchars($follower->username));
		}
		foreach ($user->following as $follower) {
			array_push($followingUsernames, htmlspecialchars($follower->username));
		}
		$followBtnText = "Follow";
		if (!empty($_SESSION["sess"]) && in_array($_SESSION["username"], $followerUsernames))
			$followBtnText = "Unfollow";
		$defaultBannerFilename = parse_url($api->defaultBannerUrl(), PHP_URL_PATH);
		$bannerFilename = parse_url($user->fullBanner . '.thumb.' . $this->thumbType, PHP_URL_PATH);
		$banner = $user->fullBanner . '.thumb.' . $this->thumbType;

		$userHTML = '
		<div class="userBlock">'
			. (($user->banner && $bannerFilename !== $defaultBannerFilename) ? '<a class="bannerLink" href="' . $user->fullBanner . '" target="_blank" title="User banner image">
			<img class="banner" width="100%" height="175px" src="' . $banner . '"></a>' : '')
			. '<div class="userLink" title="' . htmlspecialchars($username) . '">
				<a href="' . $user->fullPfp . '" target="_blank"><img class="pfp" width="50px" height="50px" src="' . $user->fullPfp . '"></a>
				<span class="username">' . htmlspecialchars($username) . '</span>
				' . ($user->verified ? '<span class="verified" title="Verified user">
				<img class="icon" src="./img/icon/verified.png" height="14px" alt="Verified"></span>' : '') . '
				<span class="pronouns" title="Pronouns">
				' . ($user->displayPronouns && $user->pronouns ? '(' . htmlspecialchars($user->pronouns) . ')' : "") . '
				</span>
			</div>
			<span class="right">
				<a class="button primary" href="./do.php?action=follow&username='
			. htmlspecialchars($username) . '" title="' . $followBtnText . ' user">' . $followBtnText . '</a>
			</span>
			<div style="margin-top: 4px;">
				' . ($user->private ? '
					<img class="icon" src="/img/icon/lock.png" height="14px" alt="Private User" title="Private User">
					<span>Private User</span>' : '') . '
			</div>
			<div>
				' . ($user->displayName && $user->name ? '<div>Name: ' . htmlspecialchars($user->name) . '</div>' : '') . '
				' . ($user->displayBio && $user->bio ? '<div class="bio">' . htmlspecialchars($user->bio) . '</div>' : '') . '
				' . ($user->displayEmail && $user->email ? '<div>Email: ' . htmlspecialchars($user->email) . '</div>' : '') . '
				' . ($user->displayBirthday && $user->birthday ? '<div title="' . htmlspecialchars($user->birthday) .
				'">Birthday: ' . date("m/d/Y", $birthday) . '</div>' : '') . '
				<div>Rank: ' . htmlspecialchars($user->rank) . '</div>
				<div class="followCounts">
					<span title="' . implode(", ", $followerUsernames) . '">Followers: '
			. count($user->followers) . '</span>
					<span  title="' . implode(", ", $followingUsernames) . '">Following: '
			. count($user->following) . '</span>
				</div>
			</div>
		</div>';

		return $userHTML;
	}

	public function userBlock()
	{
		$user = $this->userData;

		$userHTML = '
			<div class="userBlock">
				<div>
					<a class="userLink" href="./user.php?username=' . htmlspecialchars($user->username) . '">
						<img class="pfp" width="50px" src="' . $user->pfp . '">
						<span class="username">' . htmlspecialchars($user->username) . '</span>
						' . ($user->verified ? '<span class="verified" title="Verified user">
						<img class="icon" src="./img/icon/verified.png" height="14px" alt="Verified"></span>' : '') . '
					</a>
					<span class="pronouns" title="Pronouns">
					' . ($user->displayPronouns && $user->pronouns ? '(' . htmlspecialchars($user->pronouns) . ')' : "") . '
					</span>
				</div>
				<div>
					' . (isset($user->displayName) && $user->displayName && $user->name ? '<div>Name: ' . htmlspecialchars($user->name) . '</div>' : '') . '
					' . (isset($user->displayBio) && $user->displayBio && $user->bio ? '<div class="bio">' . htmlspecialchars($user->bio) . '</div>' : '') . '
				</div>
			</div>';

		return $userHTML;
	}
}
