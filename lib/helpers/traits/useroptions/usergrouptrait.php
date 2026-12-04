<?php

namespace Sprint\Migration\Helpers\Traits\UserOptions;

use Sprint\Migration\Exceptions\HelperException;

trait UserGroupTrait
{

    /**
     * @throws HelperException
     */
    public function exportUserGroupList(): array
    {
        return $this->exportList([
            'name' => $this->getUserGroupGridId(),
        ]);
    }

    public function getUserGroupGridId(): string
    {
        return 'tbl_user_group';
    }

    /**
     * @throws HelperException
     */
    public function buildUserGroupList(array $params = []): bool
    {
        return $this->buildList($params, [
            'name' => $this->getUserGroupGridId(),
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveUserGroupList(array $params = []): bool
    {
        return $this->saveList($params, [
            'name' => $this->getUserGroupGridId(),
        ]);
    }

    public function saveUserGroupGrid(array $params = []): bool
    {
        return $this->saveGrid($this->getUserGroupGridId(), $params);
    }

}
