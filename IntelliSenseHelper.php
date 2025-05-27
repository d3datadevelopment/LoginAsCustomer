<?php

/**
 * Copyright (c) D3 Data Development (Inh. Thomas Dartsch)
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 *
 * https://www.d3data.de
 *
 * @copyright (C) D3 Data Development (Inh. Thomas Dartsch)
 * @author    D3 Data Development - Daniel Seifert <info@shopmodule.com>
 * @link      https://www.oxidmodule.com
 */

namespace D3\Remotelogin\Modules\Application\Component {

    use OxidEsales\Eshop\Application\Component\UserComponent;

    class UserComponent_remotelogin_parent extends UserComponent
    {
    }
}

namespace D3\Remotelogin\Modules\Application\Controller\Admin {

    use OxidEsales\Eshop\Application\Controller\Admin\UserMain;

    class UserMain_remotelogin_parent extends UserMain
    {
    }
}

namespace D3\Remotelogin\Modules\Application\Model {

    use OxidEsales\Eshop\Application\Model\User;

    class User_remotelogin_parent extends User
    {
    }
}
