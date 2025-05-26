<?php
/**
	简单的分页类
	注意：这个分页方法展示分页条数
	Author: adam
**/
class page_litter{
	private $limit;
	function __construct($info=[]){		
		//默认配置
		$normal=array("limit"=>'10');
		//如果外部有配置系统mearge一下		
		$result=@array_merge($normal,$info);
		$this->limit=$result['limit'];
	}
	public function init($page,$limit){
		if(is_numeric($page)==false || ceil($page)<=0){
			$page=1;
		}
		if(is_numeric($limit)==false || ceil($limit)<0){
			$limit=$this->limit;
		}		
		//从第X条开始
		$from=($page-1)*$limit;
		if($from<0){
			$from=0;
		}
		
		$res['from']=$from;
		//至第X2条结束
		$res['to']=$limit;
		return $res;
	}
}
?>