<?php
/**
 * @author LuboJ
 * @description FlatBuffers support for GraphLang FlatBuffers nodes (GraphLang.FlatBuffers.Serialize / Deserialize).
 * Browser generates FlatBuffers schema (.fbs) from wire datatypes and sends it together with compile request
 * (POST param flatbufferSchemas = hex encoded JSON [{name, fbs}, ...]). This model writes <name>.fbs into project
 * folder, runs flatc for C++ and Python (object API) and copies FlatBuffers C++ headers into project folder
 * (flatbuffers_include/) so project compiles without system installed flatbuffers (also for other targets).
 *
 * Output in project folder:
 *      <name>.fbs                  schema (also usable for GUI written in any language)
 *      <name>_generated.h          C++ code (flatc --cpp --gen-object-api)
 *      <name>_generated.py         Python code (flatc --python --gen-object-api --gen-onefile)
 *      flatbuffers_include/        FlatBuffers C++ runtime headers (header only library)
 */
class ModelFlatBuffers
{
    /**
     * @description flatc executable and FlatBuffers include dir, can be overridden by environment variables
     * GRAPHLANG_FLATC and GRAPHLANG_FLATBUFFERS_INCLUDE.
     */
    private $flatcPath;
    private $includeDir;

    function __construct(){
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

        $this->flatcPath = getenv("GRAPHLANG_FLATC");
        if (!$this->flatcPath) $this->flatcPath = $isWindows ? 'C:\\User_installed_programs\\flatbuffer\\flatc.exe' : 'flatc';

        $this->includeDir = getenv("GRAPHLANG_FLATBUFFERS_INCLUDE");
        if (!$this->includeDir) $this->includeDir = $isWindows ? 'C:\\User_installed_programs\\flatbuffer\\include' : '/usr/include';
    }

    /**
     * @description Decode POST param flatbufferSchemas.
     * @param string $schemasHex hex encoded JSON
     * @return array list of ["name" => ..., "fbs" => ...], invalid entries are skipped
     */
    function decodeSchemas($schemasHex){
        $schemas = array();
        if (!$schemasHex) return $schemas;
        $json = @hex2bin($schemasHex);
        if ($json === false) return $schemas;
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) return $schemas;
        foreach ($decoded as $item){
            if (!is_array($item) || !isset($item["name"]) || !isset($item["fbs"])) continue;
            $schemas[] = array("name" => (string)$item["name"], "fbs" => (string)$item["fbs"]);
        }
        return $schemas;
    }

    /**
     * @description Run flatc with arguments (no shell is used, arguments are passed directly).
     * @return array ["exitCode" => int, "output" => string]
     */
    private function runFlatc($args, $workingDir){
        $command = array_merge(array($this->flatcPath), $args);
        $descriptors = array(0 => array("pipe", "r"), 1 => array("pipe", "w"), 2 => array("pipe", "w"));
        $process = @proc_open($command, $descriptors, $pipes, $workingDir);
        if (!is_resource($process)){
            return array("exitCode" => -1, "output" => "Unable to run flatc: ".$this->flatcPath);
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        return array("exitCode" => $exitCode, "output" => $output);
    }

    /**
     * @description Copy FlatBuffers C++ headers into project folder flatbuffers_include/flatbuffers/.
     */
    private function copyIncludeDir($projectOutputDir){
        $sourceDir = $this->includeDir.DIRECTORY_SEPARATOR."flatbuffers";
        if (!is_dir($sourceDir)) return false;
        $targetDir = $projectOutputDir.DIRECTORY_SEPARATOR."flatbuffers_include".DIRECTORY_SEPARATOR."flatbuffers";
        if (is_file($targetDir.DIRECTORY_SEPARATOR."flatbuffers.h")) return true;       //already copied
        @mkdir($targetDir, 0777, true);

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $item){
            $target = $targetDir.DIRECTORY_SEPARATOR.$iterator->getSubPathName();
            if ($item->isDir()){
                @mkdir($target, 0777, true);
            }else{
                @copy($item->getPathname(), $target);
            }
        }
        return is_file($targetDir.DIRECTORY_SEPARATOR."flatbuffers.h");
    }

    /**
     * @description Write schemas into project folder and generate C++ and Python code by flatc.
     * @param array $schemas result of decodeSchemas()
     * @param string $projectOutputDir project folder (same as for main.cpp / main.py)
     * @return array ["status" => 1 OK / 0 error, "errorMsg", "message", "files" => [...], "schemas" => [...]]
     */
    function generate($schemas, $projectOutputDir){
        $result = array("status" => 1, "errorMsg" => "", "message" => "", "files" => array(), "schemas" => array());
        if (count($schemas) == 0) return $result;

        if (!$projectOutputDir){
            $result["status"] = 0;
            $result["errorMsg"] .= "FlatBuffers: project folder does not exist\n";
            return $result;
        }
        @mkdir($projectOutputDir, 0777, true);
        $absoluteProjectDir = realpath($projectOutputDir);

        foreach ($schemas as $schema){
            $name = $schema["name"];
            if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $name)){
                $result["status"] = 0;
                $result["errorMsg"] .= "FlatBuffers: invalid schema name '".$name."'\n";
                continue;
            }

            $fbsFileName = $name.".fbs";
            file_put_contents($absoluteProjectDir.DIRECTORY_SEPARATOR.$fbsFileName, $schema["fbs"]);

            $flatcResult = $this->runFlatc(array("--cpp", "--gen-object-api", "--python", "--gen-onefile", "-o", ".", $fbsFileName), $absoluteProjectDir);
            if ($flatcResult["exitCode"] != 0){
                $result["status"] = 0;
                $result["errorMsg"] .= "FlatBuffers: flatc failed for ".$fbsFileName.":\n".$flatcResult["output"]."\n";
                continue;
            }
            if (trim($flatcResult["output"]) != "") $result["message"] .= "flatc ".$fbsFileName.": ".trim($flatcResult["output"])."\n";

            $generatedFiles = array($fbsFileName, $name."_generated.h", $name."_generated.py");
            foreach ($generatedFiles as $generatedFile){
                if (is_file($absoluteProjectDir.DIRECTORY_SEPARATOR.$generatedFile)){
                    $result["files"][] = $absoluteProjectDir.DIRECTORY_SEPARATOR.$generatedFile;
                }
            }
            $result["schemas"][] = $name;
            $result["message"] .= "FlatBuffers: generated C++ and Python code for schema ".$name."\n";
        }

        if (!$this->copyIncludeDir($absoluteProjectDir)){
            $result["message"] .= "FlatBuffers: C++ headers not found in ".$this->includeDir.", C++ code needs flatbuffers/flatbuffers.h installed on system\n";
        }

        return $result;
    }
}
?>
