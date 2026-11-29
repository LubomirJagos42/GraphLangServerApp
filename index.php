<?php
$EXECUTION_START_TIME = microtime(true);

session_start();

include_once("application/config_database.php");
include_once("application/ControllerDefault.php");
include_once("application/ControllerOsCommands.php");

	$controller = new ControllerDefault($db_conn);
	$controllerOsCommands = new ControllerOsCommands($db_conn);

	$GENERATE_SCRIPT_EXECUTION_TIME = true;

	$q = "";
	$usertoken = "";
	if (isset($_GET['q'])) $q = $_GET['q'];
	if (isset($_GET['token'])) $usertoken = $_GET['token'];

	#
	#	Basic routing based on 'q' param from url
	#
	if ($q == "experiment"){
		$controller->doDefaultRouting();
	}else if($q == "ide"){
		$controller->doGraphLangIDE();	
	}else if($q == "shapeDesigner"){
		$controller->doGraphLangShapeDesigner();
	}else if($q == "codeEditor"){
		$controller->doGraphLangCodeEditor();
	}else if($q == "loadNodesFromServer"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doLoadNodesFromServer();	
	}else if($q == "uploadNodesToServer"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doUploadNodesToServer();	
	}else if($q == "getOrderedNodes"){
		$controller->doGetOrderedNodes();
	}else if($q == "getNodeJavascriptCode"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doGetNodeJavascriptCode();
	}else if($q == "updateNodeJavascriptCode"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doUpdateNodeJavascriptCode();
	}else if($q == "replaceNodeSchematicJsonDocument"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doReplaceNodeSchematicJsonDocument();
	}else if($q == "getJavascriptForNodes"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doGetJavascriptForNodes();
	}else if($q == "getJavascriptCheckProjectSchematicNodes"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doGetJavascriptCheckProjectSchematicNodes();
	}else if($q == "displayPageCheckProjectSchematicNodes"){
		$controller->doDisplayPageCheckProjectSchematicNodes();
	}else if($q == "projectCategoriesNodesEditor"){
		$controller->doProjectCategoriesNodesEditor();
	}else if($q == "projectCategoryTreeEditor"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doProjectCategoryTreeEditor();
	}else if($q == "userLogin"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doUserLogin();
	}else if($q == "userLoginForm"){
		$controller->doUserLoginForm();
	}else if($q == "logout"){
		$controller->doUserLogout();
	}else if($q == "userProjectList"){
		$controller->doUserProjectList();
	}else if($q == "createProject"){
		$controller->doCreateProject();
	}else if($q == "getProjectInfo"){
		$controller->doGetProjectInfo();
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
	}else if($q == "updateProjectDetails"){
		$controller->doUpdateProjectDetails();
	}else if($q == "userProjectDeployment"){
		$controller->doUserProjectDeployment();
	}else if ($q == "userMediaStorage"){
		$controller->doUserMediaStorage();
	}else if($q == "isUserLogged"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doIsUserLogged();
	}else if($q == "downloadIde"){
		$controller->doDownloadIde();
	}else if($q == "deleteProject"){
		$controller->doDeleteProject();
	}else if($q == "compileProject"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doCompileProject();
	}else if($q == "flatbufferCompileSchema"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doFlatbufferCompileSchema();
	}else if($q == "compileProjectPython"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doCompileProjectPython();
	}else if($q == "categoryOperation"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doCategoryOperation();
	}else if($q == "nodeOperation"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doNodeOperation();
	}else if($q == "nodeUpload"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doNodeUpload();
	}else if ($q == "runPythonCppDebugServer"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controllerOsCommands->doRunPythonCppDebugServer();
	}else if ($q == "runPythonDebugServer"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controllerOsCommands->doRunPythonDebugServer();
	}else if ($q == "registerUserViaEmail"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doRegisterUserViaEmail();
	}else if ($q == "runProject"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doRunProject();
	}else if ($q == "checkIfProcessIsRunning"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doCheckIfProcessIsRunning();
	}else if ($q == "getPlatformioInfo"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doGetPlatformioInfo();
	}else if ($q == "mediaStorageOperation"){
		$GENERATE_SCRIPT_EXECUTION_TIME = false;
		$controller->doMediaStorageOperation();
	}else{
		$controller->doNotFound();
	}
	
mysqli_close($db_conn);	
$EXECUTION_TOTAL_TIME_SECONDS = microtime(true) - $EXECUTION_START_TIME;
if ($GENERATE_SCRIPT_EXECUTION_TIME) echo("<!-- Total execution time: " . $EXECUTION_TOTAL_TIME_SECONDS . "s -->\n");
?>
