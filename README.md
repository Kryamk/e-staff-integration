
# E-Staff Service

Сервис для работы с вакансиями и справочниками через SOAP-интерфейс.  
Реализован на PHP и интегрируется с Bitrix.

## Структура проекта

```
www/local/
├─ tools/
│  └─ services/
│     └─ RecruitService.php       # точка входа SOAP, транспорт
└─ include/app/EStaff/
   ├─ Service/
   │  ├─ VacancyService.php       # бизнес-логика вакансий
   │  └─ DictionaryService.php   # бизнес-логика справочников (регионы)
   ├─ Soap/
   │  ├─ SoapRequest.php         # работа с SOAP-запросами
   │  ├─ SoapResponse.php        # формирование SOAP-ответов
   │  └─ SoapException.php       # исключения SOAP
   ├─ Exceptions/
   │  └─ DomainException.php     # бизнес-исключения
   └─ mocks/                     # тестовые SOAP-запросы
```

## Используемые методы

- **AddVacancy** – добавить вакансию
- **EditVacancy** – редактировать вакансию
- **DeleteVacancy** – удалить вакансию
- **GetVacancies** – получить список вакансий
- **GetVacancyUrl** – получить URL вакансии на сайте
- **PutList** – загрузить/обновить справочники (например, регионы)

## Mock-режим

Для локального тестирования без e-staff:

/local/tools/services/RecruitService.php?mock=AddVacancy

XML-файлы берутся из:

/local/include/app/EStaff/mocks/
