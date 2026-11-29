<?php

namespace Sprint\Migration\Helpers\Traits\UserOptions;

use Sprint\Migration\Exceptions\HelperException;

trait UserTrait
{
    /**
     * @throws HelperException
     */
    public function exportUserList(): array
    {
        return $this->exportList([
            'name' => $this->getUserGridId(),
        ]);
    }

    public function getUserGridId(): string
    {
        return 'tbl_user';
    }

    /**
     * @throws HelperException
     */
    public function buildUserList(array $listData = []): bool
    {
        return $this->buildList($listData, [
            'name' => $this->getUserGridId(),
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveUserList(array $listData = []): bool
    {
        return $this->saveList($listData, [
            'name' => $this->getUserGridId(),
        ]);
    }

    public function saveUserGrid(array $params = []): bool
    {
        return $this->saveGrid($this->getUserGridId(), $params);
    }

    /**
     * @throws HelperException
     */
    public function exportUserForm(): array
    {
        return $this->exportForm([
            'name' => 'user_edit',
        ]);
    }

    /**
     * @throws HelperException
     */
    public function buildUserForm(array $formData = []): void
    {
        $this->buildForm($formData, [
            'name' => 'user_edit',
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveUserForm(array $formData = []): void
    {
        $this->saveForm($formData, [
            'name' => 'user_edit',
        ]);
    }
}
